<?php
/**
 * Liste des consultations
 * Affiche l'historique de toutes les consultations avec filtrage
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Gestion des Consultations';

require_once '../../config/database.php';
require_once '../../includes/header.php';

$filters = [];
$whereClause = "WHERE 1=1";
$params = [];

// Filtre par patient
if (isset($_GET['id_patient']) && !empty($_GET['id_patient'])) {
    $whereClause .= " AND c.id_patient = :id_patient";
    $params[':id_patient'] = (int)$_GET['id_patient'];
    $filters['id_patient'] = (int)$_GET['id_patient'];
}

// Filtre par médecin
if (isset($_GET['id_medecin']) && !empty($_GET['id_medecin'])) {
    $whereClause .= " AND c.id_medecin = :id_medecin";
    $params[':id_medecin'] = (int)$_GET['id_medecin'];
    $filters['id_medecin'] = (int)$_GET['id_medecin'];
}

// Filtre par statut
if (isset($_GET['statut']) && !empty($_GET['statut'])) {
    $whereClause .= " AND c.statut = :statut";
    $params[':statut'] = $_GET['statut'];
    $filters['statut'] = $_GET['statut'];
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Total consultations
$totalResult = fetchOne("SELECT COUNT(*) as total FROM consultation c $whereClause", $params);
$totalConsultations = $totalResult['total'];
$totalPages = ceil($totalConsultations / $limit);

// Récupération des consultations
$query = "
    SELECT c.*, 
           p.nom as patient_nom, p.prenom as patient_prenom,
           m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM consultation c
    JOIN patient p ON c.id_patient = p.id_patient
    JOIN medecin m ON c.id_medecin = m.id_medecin
    $whereClause
    ORDER BY c.date_consultation DESC
    LIMIT :limit OFFSET :offset
";

$params[':limit'] = $limit;
$params[':offset'] = $offset;
$consultations = fetchAll($query, $params);

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-stethoscope me-2"></i>Gestion des Consultations</h1>
    <a href="create.php" class="btn btn-hospital">
        <i class="fas fa-plus me-1"></i>Nouvelle consultation
    </a>
</div>

<!-- Filtres -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="statut" class="form-label">Statut</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="">-- Tous --</option>
                    <?php foreach(['Planifiée', 'En cours', 'Terminée', 'Annulée'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo (isset($filters['statut']) && $filters['statut'] === $s) ? 'selected' : ''; ?>>
                            <?php echo $s; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-hospital flex-grow-1">
                    <i class="fas fa-filter me-1"></i>Filtrer
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>Réinitialiser
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tableau -->
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!empty($consultations)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Médecin</th>
                            <th>Spécialité</th>
                            <th>Motif</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultations as $c): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($c['date_consultation'])); ?></td>
                                <td><?php echo htmlspecialchars($c['patient_prenom'] . ' ' . $c['patient_nom']); ?></td>
                                <td>Dr. <?php echo htmlspecialchars($c['medecin_nom']); ?></td>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($c['specialite']); ?></span></td>
                                <td><?php echo substr(htmlspecialchars($c['motif']), 0, 35); ?>...</td>
                                <td>
                                    <span class="badge bg-<?php echo $c['statut'] === 'Terminée' ? 'success' : ($c['statut'] === 'En cours' ? 'warning' : 'secondary'); ?>">
                                        <?php echo htmlspecialchars($c['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view.php?id=<?php echo $c['id_consultation']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-heartbeat fa-4x text-muted mb-3"></i>
                <h4>Aucune consultation trouvée</h4>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
