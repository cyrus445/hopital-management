<?php
/**
 * Détails d'une consultation et son dossier médical généré
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Détails de la consultation';

require_once '../../config/database.php';
require_once '../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) die("<div class='alert alert-danger'>Erreur: ID manquant.</div>");

// Récupération de la consultation
$consultation = fetchOne("
    SELECT c.*, 
           p.nom as patient_nom, p.prenom as patient_prenom, p.numero_dossier,
           m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM consultation c
    JOIN patient p ON c.id_patient = p.id_patient
    JOIN medecin m ON c.id_medecin = m.id_medecin
    WHERE c.id_consultation = :id
", [':id' => $id]);

if (!$consultation) die("<div class='alert alert-danger'>Consultation non trouvée.</div>");

// Récupération du dossier médical
$dossier = fetchOne("
    SELECT * FROM dossier_medical WHERE id_consultation = :id
", [':id' => $id]);

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-stethoscope me-2"></i>Détails de la consultation</h1>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i>Retour
    </a>
</div>

<!-- Informations principales -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-user-injured me-2"></i>Patient</h6>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <strong><?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']); ?></strong><br>
                    <small class="text-muted">Dossier: <?php echo htmlspecialchars($consultation['numero_dossier']); ?></small>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-user-md me-2"></i>Médecin</h6>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <strong>Dr. <?php echo htmlspecialchars($consultation['medecin_nom'] . ' ' . $consultation['medecin_prenom']); ?></strong><br>
                    <small class="text-muted"><?php echo htmlspecialchars($consultation['specialite']); ?></small>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Détails de la consultation -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="fas fa-file-alt me-2"></i>Consultation</h6>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Date:</strong> <?php echo date('d/m/Y à H:i', strtotime($consultation['date_consultation'])); ?></p>
                <p><strong>Statut:</strong> <span class="badge bg-success"><?php echo htmlspecialchars($consultation['statut']); ?></span></p>
            </div>
            <div class="col-md-6">
                <?php if ($consultation['prochaine_visite']): ?>
                    <p><strong>Prochaine visite:</strong> <?php echo date('d/m/Y', strtotime($consultation['prochaine_visite'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <hr>
        
        <p><strong>Motif:</strong></p>
        <div class="bg-light p-3 rounded mb-3">
            <?php echo nl2br(htmlspecialchars($consultation['motif'])); ?>
        </div>
        
        <?php if (!empty($consultation['symptomes'])): ?>
            <p><strong>Symptômes:</strong></p>
            <div class="bg-light p-3 rounded mb-3">
                <?php echo nl2br(htmlspecialchars($consultation['symptomes'])); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($consultation['diagnostique'])): ?>
            <p><strong>Diagnostic:</strong></p>
            <div class="bg-light p-3 rounded mb-3">
                <?php echo nl2br(htmlspecialchars($consultation['diagnostique'])); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($consultation['recommandations'])): ?>
            <p><strong>Recommandations:</strong></p>
            <div class="bg-light p-3 rounded">
                <?php echo nl2br(htmlspecialchars($consultation['recommandations'])); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Dossier médical généré automatiquement -->
<?php if ($dossier): ?>
    <div class="card shadow-sm border-info">
        <div class="card-header bg-info text-white">
            <h6 class="mb-0"><i class="fas fa-file-medical me-2"></i>Dossier Médical (Généré automatiquement)</h6>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Ce dossier a été créé automatiquement lors de la consultation.
            </div>
            
            <?php if (!empty($dossier['prescription'])): ?>
                <div class="mb-4">
                    <h6 class="border-bottom pb-2"><i class="fas fa-pills me-2"></i>Prescription</h6>
                    <div class="bg-light p-3 rounded">
                        <?php echo nl2br(htmlspecialchars($dossier['prescription'])); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($dossier['examens_demandes'])): ?>
                <div class="mb-4">
                    <h6 class="border-bottom pb-2"><i class="fas fa-microscope me-2"></i>Examens demandés</h6>
                    <div class="bg-light p-3 rounded">
                        <?php echo nl2br(htmlspecialchars($dossier['examens_demandes'])); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($dossier['notes_medecin'])): ?>
                <div class="mb-4">
                    <h6 class="border-bottom pb-2"><i class="fas fa-sticky-note me-2"></i>Notes du médecin</h6>
                    <div class="bg-light p-3 rounded">
                        <?php echo nl2br(htmlspecialchars($dossier['notes_medecin'])); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <p class="text-muted small">
                <i class="fas fa-calendar me-1"></i>
                Créé le: <?php echo date('d/m/Y à H:i', strtotime($dossier['date_creation'])); ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
