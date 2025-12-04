<?php
/**
 * Page d'accueil - Tableau de bord du système
 * Affiche les statistiques et résumés des différents modules
 */

// Configuration
define('BASE_URL', '/hopital-management/');
$pageTitle = 'Tableau de bord';

// Inclusion des fichiers requis
require_once 'config/database.php';
require_once 'includes/header.php';

// Récupération des statistiques
try {
    $pdo = getDBConnection();
    
    // Statistiques générales
    $stats = [
        'patients' => fetchOne("SELECT COUNT(*) as total FROM patient"),
        'medecins' => fetchOne("SELECT COUNT(*) as total FROM medecin WHERE statut = 'Actif'"),
        'salles' => fetchOne("SELECT COUNT(*) as total FROM salle WHERE statut = 'Disponible'"),
        'consultations' => fetchOne("SELECT COUNT(*) as total FROM consultation WHERE DATE(date_consultation) = CURDATE()"),
        'hospitalises' => fetchOne("SELECT COUNT(*) as total FROM patient WHERE statut = 'Hospitalisé'"),
        'attente' => fetchOne("SELECT COUNT(*) as total FROM patient WHERE statut = 'En attente'")
    ];
    
    // Récupération des dernières consultations
    $recentConsultations = fetchAll("
        SELECT c.*, p.nom as patient_nom, p.prenom as patient_prenom, 
               m.nom as medecin_nom, m.prenom as medecin_prenom
        FROM consultation c
        JOIN patient p ON c.id_patient = p.id_patient
        JOIN medecin m ON c.id_medecin = m.id_medecin
        ORDER BY c.date_consultation DESC
        LIMIT 5
    ");
    
    // Récupération des patients en attente
    $patientsAttente = fetchAll("
        SELECT * FROM patient 
        WHERE statut = 'En attente' 
        ORDER BY date_admission ASC 
        LIMIT 5
    ");
    
    // Récupération des salles occupées
    $sallesOccupees = fetchAll("
        SELECT s.*, p.nom, p.prenom 
        FROM salle s 
        LEFT JOIN patient p ON s.id_salle = p.id_salle 
        WHERE s.statut = 'Occupée'
    ");

} catch (PDOException $e) {
    // Gestion des erreurs
    $error = "Erreur lors du chargement des données: " . $e->getMessage();
}
?>

<!-- Section des statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card bg-primary text-white">
            <i class="fas fa-user-injured"></i>
            <h3><?php echo $stats['patients']['total'] ?? 0; ?></h3>
            <p>Patients enregistrés</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success text-white">
            <i class="fas fa-user-md"></i>
            <h3><?php echo $stats['medecins']['total'] ?? 0; ?></h3>
            <p>Médecins actifs</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info text-white">
            <i class="fas fa-bed"></i>
            <h3><?php echo $stats['salles']['total'] ?? 0; ?></h3>
            <p>Salles disponibles</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning text-white">
            <i class="fas fa-stethoscope"></i>
            <h3><?php echo $stats['consultations']['total'] ?? 0; ?></h3>
            <p>Consultations aujourd'hui</p>
        </div>
    </div>
</div>

<!-- Deux colonnes principales -->
<div class="row">
    <!-- Colonne de gauche : Consultations récentes -->
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Consultations récentes
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($recentConsultations)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient</th>
                                    <th>Médecin</th>
                                    <th>Motif</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentConsultations as $consultation): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($consultation['date_consultation'])); ?></td>
                                        <td><?php echo htmlspecialchars($consultation['patient_nom'] . ' ' . $consultation['patient_prenom']); ?></td>
                                        <td>Dr. <?php echo htmlspecialchars($consultation['medecin_nom']); ?></td>
                                        <td><?php echo substr($consultation['motif'], 0, 50) . '...'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $consultation['statut'] == 'Terminée' ? 'success' : 
                                                       ($consultation['statut'] == 'En cours' ? 'warning' : 'info'); 
                                            ?>">
                                                <?php echo $consultation['statut']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-3">
                        <a href="<?php echo BASE_URL; ?>modules/consultations/" class="btn btn-hospital">
                            <i class="fas fa-list me-1"></i>Voir toutes les consultations
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Aucune consultation récente à afficher.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Colonne de droite : Résumé -->
    <div class="col-md-4">
        <!-- Patients en attente -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Patients en attente (<?php echo $stats['attente']['total'] ?? 0; ?>)
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($patientsAttente)): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($patientsAttente as $patient): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?></strong><br>
                                    <small class="text-muted">
                                        Admission: <?php echo date('d/m/Y H:i', strtotime($patient['date_admission'])); ?>
                                    </small>
                                </div>
                                <a href="<?php echo BASE_URL; ?>modules/patients/edit.php?id=<?php echo $patient['id_patient']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Aucun patient en attente.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Salles occupées -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="fas fa-bed me-2"></i>Salles occupées (<?php echo count($sallesOccupees); ?>)
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($sallesOccupees)): ?>
                    <div class="row">
                        <?php foreach ($sallesOccupees as $salle): ?>
                            <div class="col-6 mb-2">
                                <div class="border rounded p-2 text-center">
                                    <strong><?php echo htmlspecialchars($salle['nom_salle']); ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($salle['nom'] ?? 'Vacant'); ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Toutes les salles sont disponibles.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Section des actions rapides -->
<div class="card shadow-sm mt-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">
            <i class="fas fa-bolt me-2"></i>Actions rapides
        </h5>
    </div>
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-2 col-4 mb-3">
                <a href="<?php echo BASE_URL; ?>modules/patients/add.php" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-user-plus fa-2x text-primary mb-2"></i>
                        <p class="mb-0">Nouveau patient</p>
                    </div>
                </a>
            </div>
            <div class="col-md-2 col-4 mb-3">
                <a href="<?php echo BASE_URL; ?>modules/consultations/create.php" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-stethoscope fa-2x text-success mb-2"></i>
                        <p class="mb-0">Nouvelle consultation</p>
                    </div>
                </a>
            </div>
            <div class="col-md-2 col-4 mb-3">
                    <a href="<?php echo BASE_URL; ?>modules/pharmacies/" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-pills fa-2x text-info mb-2"></i>
                        <p class="mb-0">Pharmacie</p>
                    </div>
                </a>
            </div>
            <div class="col-md-2 col-4 mb-3">
                <a href="<?php echo BASE_URL; ?>modules/caisse/" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-calculator fa-2x text-warning mb-2"></i>
                        <p class="mb-0">Caisse</p>
                    </div>
                </a>
            </div>
            <div class="col-md-2 col-4 mb-3">
                <a href="<?php echo BASE_URL; ?>modules/dossiers/" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-file-medical fa-2x text-danger mb-2"></i>
                        <p class="mb-0">Dossiers</p>
                    </div>
                </a>
            </div>
            <div class="col-md-2 col-4 mb-3">
                <a href="<?php echo BASE_URL; ?>reports.php" class="text-decoration-none">
                    <div class="border rounded p-3">
                        <i class="fas fa-chart-bar fa-2x text-secondary mb-2"></i>
                        <p class="mb-0">Rapports</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// Inclusion du pied de page
require_once 'includes/footer.php';
?>