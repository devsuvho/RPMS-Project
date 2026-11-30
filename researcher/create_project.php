<?php
/**
 * Researcher: Submit New Research Project Proposal (FR-06, FR-07, FR-09)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

$errors = [];
$old = [
    'title'             => '',
    'research_domain'   => '',
    'abstract'          => '',
    'problem_statement' => '',
    'objectives'        => '',
    'methodology'       => '',
    'expected_outcomes' => '',
    'submitted_at'      => date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($old as $key => $default) {
        $old[$key] = trim((string)($_POST[$key] ?? $default));
    }

    if (strlen($old['title']) < 5) {
        $errors[] = 'Project title must be at least 5 characters.';
    }
    if ($old['research_domain'] === '') {
        $errors[] = 'Research domain is required.';
    }
    if ($old['abstract'] === '') {
        $errors[] = 'Abstract is required.';
    }
    if ($old['problem_statement'] === '') {
        $errors[] = 'Problem statement is required.';
    }
    if ($old['objectives'] === '') {
        $errors[] = 'Research objectives are required.';
    }
    if ($old['methodology'] === '') {
        $errors[] = 'Proposed methodology is required.';
    }
    if ($old['expected_outcomes'] === '') {
        $errors[] = 'Expected outcomes are required.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['submitted_at'])) {
        $errors[] = 'Please provide a valid submission date.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $projectCode = generateProjectCode($pdo);
            $stmt = $pdo->prepare(
                "INSERT INTO projects (
                    project_code, researcher_id, supervisor_id, title, research_domain,
                    abstract, objectives, problem_statement, methodology, expected_outcomes,
                    status, submitted_at, updated_at
                 ) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, 'Pending Review', ?, NOW())"
            );
            $stmt->execute([
                $projectCode,
                $uid,
                $old['title'],
                $old['research_domain'],
                $old['abstract'],
                $old['objectives'],
                $old['problem_statement'],
                $old['methodology'],
                $old['expected_outcomes'],
                $old['submitted_at'],
            ]);
            $projectId = (int)$pdo->lastInsertId();

            // Optional supporting document upload
            if (!empty($_FILES['proposal_doc']) && ($_FILES['proposal_doc']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadRes = handleDocumentUpload($pdo, $projectId, $projectCode, $uid, $_FILES['proposal_doc'], 'Proposal Document - ' . $projectCode);
                if (!$uploadRes['success']) {
                    throw new RuntimeException($uploadRes['error']);
                }
            }

            notifyAdmins(
                $pdo,
                sprintf('New research proposal %s submitted by %s.', $projectCode, $currentUser['name']),
                'proposal_submitted',
                BASE_URL . '/admin/assign_supervisor.php?project_id=' . $projectId
            );

            $pdo->commit();
            setFlash('success', "Research proposal submitted successfully! Assigned Project ID: {$projectCode}");
            header('Location: ' . BASE_URL . '/researcher/projects.php?view=' . $projectId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Submit New Project';
$activeNav = 'create_project';
include __DIR__ . '/../includes/header.php';
?>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title"><i class="fa-solid fa-file-circle-plus me-2 text-teal"></i>New Research Proposal Form</h2>
        <span class="badge badge-soft-teal">Auto-ID: RPMS-<?= date('Y') ?>-XXXX</span>
    </div>
    <div class="rpms-card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrfField() ?>

            <div class="row g-3">
                <div class="col-md-8">
                    <label for="title" class="form-label">Project Title *</label>
                    <input type="text" class="form-control" id="title" name="title" value="<?= e($old['title']) ?>" required minlength="5" placeholder="Enter concise academic research title">
                </div>

                <div class="col-md-4">
                    <label for="submitted_at" class="form-label">Submission Date *</label>
                    <input type="date" class="form-control" id="submitted_at" name="submitted_at" value="<?= e($old['submitted_at']) ?>" required>
                </div>

                <div class="col-md-6">
                    <label for="research_domain" class="form-label">Research Domain *</label>
                    <input type="text" class="form-control" id="research_domain" name="research_domain" value="<?= e($old['research_domain']) ?>" required placeholder="e.g., Artificial Intelligence, Cybersecurity, Bioinformatics">
                </div>

                <div class="col-md-6">
                    <label for="proposal_doc" class="form-label">Supporting Proposal Document (Optional)</label>
                    <input type="file" class="form-control" id="proposal_doc" name="proposal_doc" accept=".pdf,.doc,.docx,.csv,.xlsx,.zip">
                    <div class="form-text">Allowed: PDF, DOC, DOCX, CSV, XLSX, ZIP (Max 10 MB).</div>
                </div>

                <div class="col-12">
                    <label for="abstract" class="form-label">Abstract *</label>
                    <textarea class="form-control" id="abstract" name="abstract" rows="3" required placeholder="Summarize the research scope, motivation, and approach..."><?= e($old['abstract']) ?></textarea>
                </div>

                <div class="col-12">
                    <label for="problem_statement" class="form-label">Problem Statement *</label>
                    <textarea class="form-control" id="problem_statement" name="problem_statement" rows="3" required placeholder="Describe the specific research gap or problem being addressed..."><?= e($old['problem_statement']) ?></textarea>
                </div>

                <div class="col-md-6">
                    <label for="objectives" class="form-label">Research Objectives *</label>
                    <textarea class="form-control" id="objectives" name="objectives" rows="4" required placeholder="List clear, measurable research objectives..."><?= e($old['objectives']) ?></textarea>
                </div>

                <div class="col-md-6">
                    <label for="methodology" class="form-label">Proposed Methodology *</label>
                    <textarea class="form-control" id="methodology" name="methodology" rows="4" required placeholder="Outline experimental setup, datasets, tools, and evaluation metrics..."><?= e($old['methodology']) ?></textarea>
                </div>

                <div class="col-12">
                    <label for="expected_outcomes" class="form-label">Expected Outcomes *</label>
                    <textarea class="form-control" id="expected_outcomes" name="expected_outcomes" rows="3" required placeholder="Describe anticipated publications, prototypes, or benchmarks..."><?= e($old['expected_outcomes']) ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= BASE_URL ?>/researcher/projects.php" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-teal px-4">
                    <i class="fa-solid fa-paper-plane me-1"></i> Submit Proposal
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
