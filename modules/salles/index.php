<?php
/**
 * Gestion des salles/chambres
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Gestion des Salles';

require_once '../../config/database.php';
require_once '../../includes/header.php';

$salles = fetchAll("
    SELECT s.*, COUNT(p.id_patient) as patients_count
    FROM salle s
    LEFT JOIN patient p ON s.id_salle = p.id_salle AND p.statut != 'Sorti'
    GROUP BY s.id_salle
    ORDER BY s.nom_salle ASC
");

$stats = [
    'total' => count($salles),
    'disponibles' => count(array_filter($salles, fn($s) => $s['statut'] === 'Disponible')),
    'occupees' => count(array_filter($salles, fn($s) => $s['statut'] === 'Occupée')),
    'nettoyage' => count(array_filter($salles, fn($s) => $s['statut'] === 'En nettoyage'))
];

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-bed me-2"></i>Gestion des Salles</h1>
    <a href="add.php" class="btn btn-hospital"><i class="fas fa-plus me-1"></i>Ajouter une salle</a>
</div>

<div class="row mb-4">
    <div class="col-md-3 col-6">
        <div class="card text-center"><div class="card-body"><h6>Total</h6><h4><?php echo $stats['total']; ?></h4></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card text-center bg-success-light"><div class="card-body"><h6>Disponibles</h6><h4><?php echo $stats['disponibles']; ?></h4></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card text-center bg-warning-light"><div class="card-body"><h6>Occupées</h6><h4><?php echo $stats['occupees']; ?></h4></div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card text-center bg-info-light"><div class="card-body"><h6>En nettoyage</h6><h4><?php echo $stats['nettoyage']; ?></h4></div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!empty($salles)): ?>
            <div class="row">
                <?php foreach ($salles as $s): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="card border-<?php echo $s['statut'] === 'Disponible' ? 'success' : ($s['statut'] === 'Occupée' ? 'warning' : 'info'); ?>">
                            <div class="card-header">
                                <h6 class="mb-0"><?php echo htmlspecialchars($s['nom_salle']); ?></h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Type:</strong> <?php echo htmlspecialchars($s['type_salle']); ?></p>
                                <p class="mb-1"><strong>Capacité:</strong> <?php echo $s['capacite']; ?> lit(s)</p>
                                <p class="mb-3">
                                    <strong>Patients:</strong> <span class="badge bg-primary"><?php echo $s['patients_count']; ?>/<?php echo $s['capacite']; ?></span>
                                </p>
                                <p class="mb-2">
                                    <strong>Statut:</strong><br>
                                    <span class="badge bg-<?php echo $s['statut'] === 'Disponible' ? 'success' : ($s['statut'] === 'Occupée' ? 'warning' : 'info'); ?>">
                                        <?php echo htmlspecialchars($s['statut']); ?>
                                    </span>
                                </p>
                                <div class="btn-group btn-group-sm w-100">
                                    <a href="edit.php?id=<?php echo $s['id_salle']; ?>" class="btn btn-outline-warning"><i class="fas fa-edit"></i></a>
                                    <a href="delete.php?id=<?php echo $s['id_salle']; ?>" class="btn btn-outline-danger" onclick="return confirm('Sûr?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
