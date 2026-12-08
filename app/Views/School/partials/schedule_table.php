<?php
$schedule = $schedule ?? [];
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead>
            <tr>
                <th>Jour</th>
                <th>Horaire</th>
                <th>Classe</th>
                <th>Matière</th>
                <th>Professeur</th>
                <th>Salle</th>
            </tr>
        </thead>
        <tbody>
            <?php if ((array) $schedule === []): ?>
                <tr>
                    <td colspan="6" class="text-muted text-center py-3">Aucun cours planifié.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ((array) $schedule as $creneau): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($creneau['jour'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($creneau['heure_debut'] ?? '') . ' – ' . (string) ($creneau['heure_fin'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($creneau['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($creneau['matiere_nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(trim((string) ($creneau['prof_prenom'] ?? '') . ' ' . (string) ($creneau['prof_nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($creneau['salle'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
