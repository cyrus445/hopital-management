<?php
/**
 * Création d'une nouvelle consultation
 * Crée une consultation ET génère automatiquement le dossier médical associé
 * TRANSACTION : les deux opérations sont atomiques (tout ou rien)
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Nouvelle Consultation';

require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Variables pour les erreurs
$errors = [];

// Récupérer les patients actifs
$patients = fetchAll("
    SELECT id_patient, nom, prenom, numero_dossier 
    FROM patient 
    WHERE statut IN ('En attente', 'En consultation', 'Hospitalisé')
    ORDER BY nom ASC, prenom ASC
");

// Récupérer les médecins actifs
$medecins = fetchAll("
    SELECT id_medecin, nom, prenom, specialite 
    FROM medecin 
    WHERE statut = 'Actif'
    ORDER BY nom ASC, prenom ASC
");

// Traitement du formulaire en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $id_patient = !empty($_POST['id_patient']) ? (int)$_POST['id_patient'] : 0;
    $id_medecin = !empty($_POST['id_medecin']) ? (int)$_POST['id_medecin'] : 0;
    $motif = trim($_POST['motif'] ?? '');
    $symptomes = trim($_POST['symptomes'] ?? '');
    $diagnostique = trim($_POST['diagnostique'] ?? '');
    $recommandations = trim($_POST['recommandations'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $examens_demandes = trim($_POST['examens_demandes'] ?? '');
    $notes_medecin = trim($_POST['notes_medecin'] ?? '');
    $prochaine_visite = trim($_POST['prochaine_visite'] ?? '');
    
    // VALIDATION DES CHAMPS OBLIGATOIRES
    if ($id_patient === 0) {
        $errors[] = "Sélectionnez un patient.";
    }
    if ($id_medecin === 0) {
        $errors[] = "Sélectionnez un médecin.";
    }
    if (empty($motif)) {
        $errors[] = "Le motif de consultation est obligatoire.";
    }
    if (empty($prescription)) {
        $errors[] = "La prescription est obligatoire.";
    }
    if (!empty($prochaine_visite) && !estDateValide($prochaine_visite, 'Y-m-d')) {
        $errors[] = "Date de visite invalide.";
    }
    
    // Si pas d'erreurs : créer consultation + dossier en transaction
    if (empty($errors)) {
        try {
            // DÉMARRER UNE TRANSACTION
            // Garantit que les deux opérations (consultation + dossier) se font ensemble ou pas du tout
            $pdo->beginTransaction();
            
            // 1. CRÉER LA CONSULTATION
            $sqlConsultation = "
                INSERT INTO consultation (
                    id_patient, id_medecin, date_consultation, motif, symptomes,
                    diagnostique, recommandations, statut, prochaine_visite
                ) VALUES (
                    :id_patient, :id_medecin, NOW(), :motif, :symptomes,
                    :diagnostique, :recommandations, 'Terminée', :prochaine_visite
                )
            ";
            
            $stmtConsultation = $pdo->prepare($sqlConsultation);
            $stmtConsultation->execute([
                ':id_patient' => $id_patient,
                ':id_medecin' => $id_medecin,
                ':motif' => $motif,
                ':symptomes' => $symptomes,
                ':diagnostique' => $diagnostique,
                ':recommandations' => $recommandations,
                ':prochaine_visite' => !empty($prochaine_visite) ? $prochaine_visite : null
            ]);
            
            // Récupérer l'ID de la consultation créée
            $id_consultation = $pdo->lastInsertId();
            
            // 2. CRÉER AUTOMATIQUEMENT LE DOSSIER MÉDICAL
            // Le dossier est créé immédiatement avec toutes les infos de la consultation
            $resume = "Motif: " . $motif . "\n" .
                      "Symptômes: " . ($symptomes ?: "Non renseignés") . "\n" .
                      "Diagnostic: " . ($diagnostique ?: "À établir") . "\n" .
                      "Recommandations: " . ($recommandations ?: "Aucune");
            
            $sqlDossier = "
                INSERT INTO dossier_medical (
                    id_consultation, id_patient, id_medecin,
                    resume_consultation, prescription, examens_demandes,
                    notes_medecin, date_creation
                ) VALUES (
                    :id_consultation, :id_patient, :id_medecin,
                    :resume, :prescription, :examens_demandes,
                    :notes_medecin, NOW()
                )
            ";
            
            $stmtDossier = $pdo->prepare($sqlDossier);
            $stmtDossier->execute([
                ':id_consultation' => $id_consultation,
                ':id_patient' => $id_patient,
                ':id_medecin' => $id_medecin,
                ':resume' => $resume,
                ':prescription' => $prescription,
                ':examens_demandes' => $examens_demandes,
                ':notes_medecin' => $notes_medecin
            ]);
            
            // Récupérer l'ID du dossier créé
            $id_dossier = $pdo->lastInsertId();
            
            // 3. Mettre à jour le statut du patient si en attente
            $stmtUpdate = $pdo->prepare("
                UPDATE patient 
                SET statut = 'En consultation' 
                WHERE id_patient = :id AND statut = 'En attente'
            ");
            $stmtUpdate->execute([':id' => $id_patient]);
            
            // VALIDER LA TRANSACTION
            // Si tout s'est bien passé, commit les changements
            $pdo->commit();
            
            // Journaliser l'action pour l'audit
            journaliserAction('consultation', $id_consultation, 'INSERT', 
                'Consultation + dossier créés', null, 
                ['id_dossier' => $id_dossier]);
            
            // Rediriger avec message de succès
            $_SESSION['flash_message'] = "Consultation enregistrée. Dossier médical créé automatiquement.";
            $_SESSION['flash_type'] = 'success';
            header('Location: view.php?id=' . $id_consultation);
            exit;
            
        } catch (PDOException $e) {
            // En cas d'erreur : annuler tout (ROLLBACK)
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            
            $errors[] = "Erreur lors de l'enregistrement: " . $e->getMessage();
            error_log("Erreur consultation: " . $e->getMessage());
        }
    }
}

// Inclusion de header après traitement POST
require_once '../../includes/header.php';

?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1">
                        <i class="fas fa-stethoscope me-2 text-hospital"></i>Nouvelle Consultation
                    </h1>
                    <p class="text-muted small">
                        <i class="fas fa-info-circle me-1"></i>
                        Un dossier médical sera créé automatiquement avec cette consultation
                    </p>
                </div>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Retour
                </a>
            </div>
            
            <!-- Affichage des erreurs -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Erreurs détectées :</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-file-medical me-2"></i>Remplissez les détails de la consultation
                    </h5>
                </div>
                
                <div class="card-body">
                    <form method="POST" action="">
                        <!-- Section 1 : Patient et Médecin -->
                        <div class="row mb-4 p-3 bg-light rounded">
                            <div class="col-md-6 mb-3">
                                <label for="id_patient" class="form-label">
                                    <i class="fas fa-user-injured me-1"></i>Patient
                                    <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="id_patient" name="id_patient" required>
                                    <option value="">-- Sélectionnez un patient --</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?php echo $patient['id_patient']; ?>">
                                            <?php echo htmlspecialchars($patient['prenom'] . ' ' . $patient['nom'] . 
                                                ' (' . $patient['numero_dossier'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">
                                    Seuls les patients actifs sont listés
                                </small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="id_medecin" class="form-label">
                                    <i class="fas fa-user-md me-1"></i>Médecin
                                    <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="id_medecin" name="id_medecin" required>
                                    <option value="">-- Sélectionnez un médecin --</option>
                                    <?php foreach ($medecins as $med): ?>
                                        <option value="<?php echo $med['id_medecin']; ?>">
                                            Dr. <?php echo htmlspecialchars($med['nom'] . ' ' . $med['prenom'] . 
                                                ' (' . $med['specialite'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <!-- Section 2 : Motif et Observations -->
                        <h6 class="mb-3">
                            <i class="fas fa-file-alt me-2 text-hospital"></i>Motif et observations
                        </h6>
                        
                        <div class="mb-3">
                            <label for="motif" class="form-label">
                                Motif de consultation
                                <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="motif" name="motif" rows="3" 
                                      placeholder="Exemple: Mal de tête intense, fièvre..." required>
                                <?php echo htmlspecialchars($_POST['motif'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">Raison principale de la visite</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="symptomes" class="form-label">Symptômes observés</label>
                            <textarea class="form-control" id="symptomes" name="symptomes" rows="3"
                                      placeholder="Exemple: Fièvre 39.5°C, toux sèche...">
                                <?php echo htmlspecialchars($_POST['symptomes'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">Tous les symptômes détectés lors de l'examen</small>
                        </div>
                        
                        <hr class="my-4">
                        
                        <!-- Section 3 : Diagnostic et Traitement -->
                        <h6 class="mb-3">
                            <i class="fas fa-heartbeat me-2 text-hospital"></i>Diagnostic et traitement
                        </h6>
                        
                        <div class="mb-3">
                            <label for="diagnostique" class="form-label">Diagnostic</label>
                            <textarea class="form-control" id="diagnostique" name="diagnostique" rows="3"
                                      placeholder="Exemple: Grippe saisonnière confirmée">
                                <?php echo htmlspecialchars($_POST['diagnostique'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">Diagnostic établi après examen</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="prescription" class="form-label">
                                Prescription médicale
                                <span class="text-danger">*</span>
                                <span class="badge bg-info">Pour la pharmacie</span>
                            </label>
                            <textarea class="form-control" id="prescription" name="prescription" rows="4"
                                      placeholder="Exemple: Paracétamol 500mg x3/jour pendant 7 jours&#10;Repos complet recommandé" required>
                                <?php echo htmlspecialchars($_POST['prescription'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">
                                Médicaments avec posologie - Les pharmaciens consulteront ce champ
                            </small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="examens_demandes" class="form-label">
                                Examens complémentaires
                                <span class="badge bg-warning">Pour la caisse</span>
                            </label>
                            <textarea class="form-control" id="examens_demandes" name="examens_demandes" rows="3"
                                      placeholder="Exemple: Radiographie pulmonaire&#10;Prise de sang complet">
                                <?php echo htmlspecialchars($_POST['examens_demandes'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">
                                Examens prescrits - La caisse établira la facturation
                            </small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="recommandations" class="form-label">Recommandations</label>
                            <textarea class="form-control" id="recommandations" name="recommandations" rows="2"
                                      placeholder="Exemple: Repos complet, hydratation importante, éviter l'alcool">
                                <?php echo htmlspecialchars($_POST['recommandations'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">Conseils généraux pour le patient</small>
                        </div>
                        
                        <hr class="my-4">
                        
                        <!-- Section 4 : Suivi -->
                        <h6 class="mb-3">
                            <i class="fas fa-calendar me-2 text-hospital"></i>Suivi et notes
                        </h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="prochaine_visite" class="form-label">Prochaine visite</label>
                                <input type="date" class="form-control" id="prochaine_visite" name="prochaine_visite"
                                       value="<?php echo htmlspecialchars($_POST['prochaine_visite'] ?? ''); ?>">
                                <small class="form-text text-muted">Date proposée pour le suivi</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes_medecin" class="form-label">Notes du médecin</label>
                            <textarea class="form-control" id="notes_medecin" name="notes_medecin" rows="2"
                                      placeholder="Notes internes ou observations importantes...">
                                <?php echo htmlspecialchars($_POST['notes_medecin'] ?? ''); ?>
                            </textarea>
                            <small class="form-text text-muted">Notes privées pour les médecins</small>
                        </div>
                        
                        <hr class="my-4">
                        
                        <!-- Boutons d'action -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-hospital btn-lg">
                                <i class="fas fa-save me-1"></i>Enregistrer la consultation
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary btn-lg">
                                <i class="fas fa-times me-1"></i>Annuler
                            </a>
                        </div>
                        
                        <!-- Information importante -->
                        <div class="alert alert-info mt-4" role="alert">
                            <i class="fas fa-lightbulb me-2"></i>
                            <strong>Automatisation :</strong> 
                            Un dossier médical sera créé automatiquement avec tous les détails de cette consultation. 
                            Les deux opérations sont liées pour garantir la cohérence des données.
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
