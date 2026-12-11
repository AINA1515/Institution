<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ProduitModel;
use app\Models\School\ReservationModel;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use DomainException;
use Throwable;

/** Réservation en ligne de plusieurs livres par un utilisateur connecté. */
final class ReservationController extends Controller
{
    public function managerIndex(): void
    {
        if ($this->requireManager() === null) {
            return;
        }
        $this->render('reservations_admin', [
            'reservations' => (new ReservationModel($this->app->db()))->allForManager(),
        ]);
    }

    public function cancelByManager(string $id): void
    {
        $manager = $this->requireManager();
        if ($manager === null) {
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/gestion/reservations');
            return;
        }

        try {
            $reservationId = (int) $id;
            $model = new ReservationModel($this->app->db());
            $before = $model->findWithLines($reservationId);
            $model->cancelByManager($reservationId, (int) $manager['id_personne']);
            $reservation = (array) ($before['reservation'] ?? []);
            $this->auditEvent($manager, 'delete.logical', 'reservation', $reservationId, [
                'deletion_type' => 'logique',
                'status_before' => (string) ($reservation['statut'] ?? ''),
                'status_after' => 'annulee',
                'motif' => 'admin',
                'id_client' => (int) ($reservation['id_personne'] ?? 0),
                'total' => (float) ($reservation['total'] ?? 0),
            ]);
            Flash::set('success', 'Réservation annulée. Le stock réservé a été rendu disponible.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable $e) {
            Flash::set('error', 'La réservation n’a pas pu être annulée.');
        }
        $this->app->redirect('/gestion/reservations');
    }

    public function markAsRetired(string $id): void
    {
        $manager = $this->requireManager();
        if ($manager === null) return;
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/gestion/reservations');
            return;
        }
        try {
            $reservationId = (int) $id;
            $dateRetrait = trim((string) ($data['date_retrait'] ?? ''));
            if ($dateRetrait !== '') {
                $dateRetrait = str_replace('T', ' ', $dateRetrait);
                if (strtotime($dateRetrait) === false) throw new DomainException('La date de retrait est invalide.');
            } else { $dateRetrait = null; }
            $model = new ReservationModel($this->app->db());
            $before = $model->findWithLines($reservationId);
            $model->markAsRetired($reservationId, (int) $manager['id_personne'], $dateRetrait);
            $reservation = (array) ($before['reservation'] ?? []);
            $this->auditEvent($manager, 'update.status', 'reservation', $reservationId, [
                'status_before' => 'confirmee', 'status_after' => 'retiree',
                'id_client' => (int) ($reservation['id_personne'] ?? 0),
                'total' => (float) ($reservation['total'] ?? 0),
            ]);
            Flash::set('success', 'Réservation marquée comme retirée/livrée.');
        } catch (DomainException $e) { Flash::set('error', $e->getMessage());
        } catch (Throwable $e) { Flash::set('error', 'La réservation n’a pas pu être finalisée.'); }
        $this->app->redirect('/gestion/reservations');
    }

    public function create(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if (empty($user['email_verified_at'])) {
            $this->forbidden('Vous devez vérifier votre adresse e-mail avant de réserver un livre.');
            return;
        }

        $this->renderForm((new ProduitModel($this->app->db()))->all(), [], []);
    }

    public function store(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if (empty($user['email_verified_at'])) {
            $this->forbidden('Vous devez vérifier votre adresse e-mail avant de réserver un livre.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/reservations/ajouter');
            return;
        }

        $rawQuantities = $data['quantites'] ?? [];
        $quantities = [];
        $errors = [];
        $fieldErrors = [];
        if (!is_array($rawQuantities)) {
            $errors[] = 'Les quantités envoyées sont invalides.';
            $rawQuantities = [];
        } else {
            foreach ($rawQuantities as $productId => $rawQuantity) {
                if (!is_scalar($rawQuantity)) {
                    $rawQuantities[$productId] = '';
                    $fieldErrors[(string) $productId] = 'Saisissez une quantité entière valide.';
                    continue;
                }
                $value = trim((string) $rawQuantity);
                $rawQuantities[$productId] = $value;
                if ($value === '') {
                    continue;
                }

                $quantity = filter_var($value, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 0) {
                    $fieldErrors[(string) $productId] = 'Saisissez une quantité entière positive ou nulle.';
                    continue;
                }
                if ($quantity === 0) {
                    continue;
                }

                $id = filter_var((string) $productId, FILTER_VALIDATE_INT);
                if ($id === false || $id <= 0) {
                    $errors[] = 'Un livre sélectionné est invalide.';
                    continue;
                }
                $quantities[(int) $id] = ($quantities[(int) $id] ?? 0) + (int) $quantity;
            }
        }

        if ($quantities === [] && $errors === []) {
            $errors[] = 'Choisissez au moins un livre en indiquant une quantité.';
        }
        if ($errors !== [] || $fieldErrors !== []) {
            $this->renderForm((new ProduitModel($this->app->db()))->all(), $rawQuantities, $errors, $fieldErrors);
            return;
        }

        try {
            $reservationId = (new ReservationModel($this->app->db()))->create(
                (int) $user['id_personne'],
                $quantities
            );
            $this->app->redirect('/reservations/' . $reservationId . '/confirmation');
        } catch (DomainException $e) {
            $this->renderForm((new ProduitModel($this->app->db()))->all(), $rawQuantities, [$e->getMessage()]);
        } catch (Throwable $e) {
            $this->renderForm(
                (new ProduitModel($this->app->db()))->all(),
                $rawQuantities,
                ['La réservation n’a pas pu être enregistrée. Vérifiez le stock disponible et réessayez.']
            );
        }
    }

    public function confirmation(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $reservation = (new ReservationModel($this->app->db()))->findWithLines((int) $id);
        if ($reservation === null) {
            $this->notFound('Cette réservation n’existe pas.');
            return;
        }
        if ((int) $reservation['reservation']['id_personne'] !== (int) $user['id_personne']
            && !$this->authorization()->isAdmin($user)) {
            $this->forbidden('Vous ne pouvez consulter que vos propres réservations.');
            return;
        }

        $reservation['statusHistory'] = (new ReservationModel($this->app->db()))
            ->statusHistory((int) $reservation['reservation']['id_reservation']);
        $this->render('reservation_confirmation', $reservation);
    }

    private function renderForm(array $products, array $quantities, array $errors, array $fieldErrors = []): void
    {
        $availableProducts = array_values(array_filter(
            $products,
            static fn (array $product): bool => (int) ($product['stock'] ?? 0) > 0
        ));
        $this->render('reservation_form', [
            'products' => $availableProducts,
            'quantities' => $quantities,
            'errors' => $errors,
            'fieldErrors' => $fieldErrors,
        ]);
    }

    private function requireManager(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !$this->authorization()->isAdmin($user)) {
            $this->forbidden('Cette action est réservée au gestionnaire.');
            return null;
        }
        return $user;
    }
}
