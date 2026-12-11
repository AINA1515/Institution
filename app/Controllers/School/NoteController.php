<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\MatiereModel;
use app\Models\School\NoteModel;
use app\Models\School\PersonneModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use PDOException;

/**
 * Notes : toutes pour l'admin, celles des matières du prof, ou uniquement
 * celles de l'élève connecté.
 */
final class NoteController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $auth = $this->authorization();
        if ($auth->can($user, AuthorizationService::VIEW_NOTES) === false) {
            $this->forbidden('Cette page est réservée aux membres de l’établissement.');

            return;
        }

        $personneId = (int) ($user['id_personne'] ?? 0);
        $notes = new NoteModel($this->app->db());
        $matieres = new MatiereModel($this->app->db());

        if ($auth->isAdmin($user)) {
            $rows = $notes->allWithDetails();
            $scope = 'Toutes les notes de l’établissement.';
            $canOpenProfiles = true;
        } elseif ($auth->isProf($user)) {
            $mesMatieres = $matieres->forPersonne($personneId);
            $matiereIds = array_map(
                static fn (array $matiere): int => (int) $matiere['id_matiere'],
                $mesMatieres
            );
            $rows = $notes->forSubjects($matiereIds);
            $scope = $mesMatieres === []
                ? 'Vous n’avez aucune matière affectée.'
                : 'Notes des matières que vous enseignez : ' . implode(', ', array_map(
                    static fn (array $matiere): string => (string) $matiere['nom'],
                    $mesMatieres
                )) . '.';
            $canOpenProfiles = true;
        } else {
            $rows = $notes->forPersonne($personneId);
            $scope = 'Vos notes uniquement.';
            $canOpenProfiles = false;
        }

        $average = null;
        if ($auth->isStudent($user) && $rows !== []) {
            $total = 0.0;
            foreach ($rows as $row) {
                $total += (float) $row['valeur'];
            }
            $average = $total / count($rows);
        }

        $pagination = $this->paginate($rows);
        $this->render('notes', [
            'notes'           => $pagination['items'], 'pagination' => $pagination,
            'accessRole'      => $auth->accessRole($user),
            'scope'           => $scope,
            'average'         => $average,
            'canOpenProfiles' => $canOpenProfiles,
            'canManageNotes'  => $auth->isAdmin($user) || $auth->isProf($user),
        ]);
    }

    public function create(): void
    {
        $user = $this->requireNoteManager();
        if ($user === null) {
            return;
        }
        $this->renderNoteForm($user, [], false);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(string $id): void
    {
        $user = $this->requireNoteManager();
        if ($user === null) {
            return;
        }

        $note = (new NoteModel($this->app->db()))->find((int) $id);
        if ($note === null) {
            $this->notFound('Cette note n’existe pas.');
            return;
        }
        if (!$this->canManageSubject($user, (int) $note['id_matiere'])) {
            $this->forbidden('Vous ne pouvez modifier que les notes de vos matières.');
            return;
        }
        $this->renderNoteForm($user, $note, true);
    }

    public function update(string $id): void
    {
        $this->save((int) $id);
    }

    public function delete(string $id): void
    {
        $user = $this->requireNoteManager();
        if ($user === null) {
            return;
        }

        $noteId = (int) $id;
        $notes = new NoteModel($this->app->db());
        $note = $notes->find($noteId);
        if ($note === null) {
            $this->notFound('Cette note n’existe pas.');
            return;
        }
        if (!$this->canManageSubject($user, (int) $note['id_matiere'])) {
            $this->forbidden('Vous ne pouvez supprimer que les notes de vos matières.');
            return;
        }
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/notes');
            return;
        }

        if ($notes->delete($noteId)) {
            $this->auditEvent($user, 'delete.logical', 'note', $noteId, [
                'deletion_type' => 'logique',
                'id_eleve' => (int) ($note['id_personne'] ?? 0),
                'id_matiere' => (int) ($note['id_matiere'] ?? 0),
                'valeur' => (float) ($note['valeur'] ?? 0),
                'date_eval' => (string) ($note['date_eval'] ?? ''),
            ]);
            Flash::set('success', 'Note déplacée dans la corbeille.');
        } else {
            Flash::set('error', 'La suppression de la note a échoué.');
        }
        $this->app->redirect('/notes');
    }

    private function save(?int $id): void
    {
        $user = $this->requireNoteManager();
        if ($user === null) {
            return;
        }

        $back = $id === null ? '/notes/ajouter' : '/notes/' . $id . '/modifier';
        $notes = new NoteModel($this->app->db());
        if ($id !== null) {
            $existing = $notes->find($id);
            if ($existing === null) {
                $this->notFound('Cette note n’existe pas.');
                return;
            }
            if (!$this->canManageSubject($user, (int) $existing['id_matiere'])) {
                $this->forbidden('Vous ne pouvez modifier que les notes de vos matières.');
                return;
            }
        }

        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect($back);
            return;
        }

        $input = [
            'id_personne' => isset($data['id_personne']) && is_scalar($data['id_personne']) ? trim((string) $data['id_personne']) : '',
            'id_matiere' => isset($data['id_matiere']) && is_scalar($data['id_matiere']) ? trim((string) $data['id_matiere']) : '',
            'valeur' => isset($data['valeur']) && is_scalar($data['valeur']) ? trim((string) $data['valeur']) : '',
            'type_eval' => isset($data['type_eval']) && is_scalar($data['type_eval']) ? trim((string) $data['type_eval']) : '',
            'date_eval' => isset($data['date_eval']) && is_scalar($data['date_eval']) ? trim((string) $data['date_eval']) : '',
        ];
        $errors = [];
        $studentId = filter_var($input['id_personne'], FILTER_VALIDATE_INT);
        $subjectId = filter_var($input['id_matiere'], FILTER_VALIDATE_INT);
        $value = filter_var($input['valeur'], FILTER_VALIDATE_FLOAT);
        $student = $studentId !== false ? (new PersonneModel($this->app->db()))->findPublicProfile((int) $studentId) : null;
        if ($student === null || !in_array(AuthorizationService::ROLE_STUDENT, (array) $student['roles'], true)) {
            $errors['id_personne'] = 'Veuillez choisir un élève valide.';
        }
        if ($subjectId === false || !$this->canManageSubject($user, (int) $subjectId)) {
            $errors['id_matiere'] = 'Veuillez choisir une matière à laquelle vous avez accès.';
        }
        if ($value === false || !is_finite((float) $value) || $value < 0 || $value > 20) {
            $errors['valeur'] = 'La note doit être comprise entre 0 et 20.';
        }
        if (!in_array($input['type_eval'], ['Devoir', 'Examen', 'Controle', 'Projet'], true)) {
            $errors['type_eval'] = 'Veuillez choisir un type d’évaluation valide.';
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $input['date_eval']);
        if ($date === false || $date->format('Y-m-d') !== $input['date_eval']) {
            $errors['date_eval'] = 'Veuillez saisir une date d’évaluation valide.';
        }

        if ($errors !== []) {
            $this->renderNoteForm($user, $input, $id !== null, $errors, $id);
            return;
        }

        $fields = [
            'id_personne' => (int) $studentId, 'id_matiere' => (int) $subjectId,
            'valeur' => (float) $value, 'type_eval' => $input['type_eval'], 'date_eval' => $input['date_eval'],
        ];
        try {
            if ($id === null) {
                $notes->create($fields);
            } elseif (!$notes->update($id, $fields)) {
                $this->notFound('Cette note n’existe pas.');
                return;
            }
            Flash::set('success', $id === null ? 'Note ajoutée.' : 'Note modifiée.');
            $this->app->redirect('/notes');
        } catch (PDOException $e) {
            $this->renderNoteForm($user, $input, $id !== null, ['date_eval' => 'La note n’a pas pu être enregistrée.'], $id);
        }
    }

    private function renderNoteForm(array $user, array $note, bool $edit, array $errors = [], ?int $id = null): void
    {
        if ($id !== null) {
            $note['id_note'] = $id;
        }
        $personnes = new PersonneModel($this->app->db());
        $matieres = new MatiereModel($this->app->db());
        $subjects = $this->authorization()->isAdmin($user)
            ? $matieres->allWithDetails()
            : $matieres->forPersonne((int) $user['id_personne']);
        $this->render('note_form', [
            'note' => $note,
            'edit' => $edit,
            'errors' => $errors,
            'students' => $personnes->allPublicProfiles(AuthorizationService::ROLE_STUDENT),
            'subjects' => $subjects,
        ]);
    }

    private function requireNoteManager(): ?array
    {
        $user = $this->requireUser();
        if ($user === null) {
            return null;
        }
        if (!$this->authorization()->isAdmin($user) && !$this->authorization()->isProf($user)) {
            $this->forbidden('La gestion des notes est réservée aux professeurs et aux administrateurs.');
            return null;
        }
        return $user;
    }

    private function canManageSubject(array $user, int $subjectId): bool
    {
        if ($this->authorization()->isAdmin($user)) {
            return (new MatiereModel($this->app->db()))->find($subjectId) !== null;
        }
        foreach ((new MatiereModel($this->app->db()))->forPersonne((int) $user['id_personne']) as $subject) {
            if ((int) $subject['id_matiere'] === $subjectId) {
                return true;
            }
        }
        return false;
    }
}
