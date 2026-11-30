<?php
/**
 * RPMS Landing Page
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$loggedIn = isLoggedIn();
$dashboardLink = $loggedIn ? roleDashboardUrl((string)$_SESSION['user_role']) : BASE_URL . '/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RPMS — Research Project Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg landing-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" style="color:var(--rpms-navy);" href="<?= BASE_URL ?>/index.php">
            <span class="brand-mark"><i class="fa-solid fa-microscope"></i></span>
            <span>RPMS</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#workflow">How It Works</a></li>
                <li class="nav-item"><a class="nav-link fw-medium text-secondary" href="#roles">User Roles</a></li>
                <?php if ($loggedIn): ?>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a href="<?= e($dashboardLink) ?>" class="btn btn-teal px-4">Go to Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-navy px-3">Login</a>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <a href="<?= BASE_URL ?>/register.php" class="btn btn-teal px-4">Get Started</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    Academic Research Governance Platform
                </div>
                <h1 class="hero-title">Manage Research. Track Progress. Achieve Excellence.</h1>
                <p class="hero-subtitle">
                    A centralized web platform for universities and research institutes to submit proposals,
                    assign faculty supervisors, manage milestones, and monitor scholarly deliverables in real time.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-teal btn-lg px-4">
                        <i class="fa-solid fa-rocket me-2"></i>Get Started
                    </a>
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Login
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-preview-card">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="fw-bold text-dark"><i class="fa-solid fa-diagram-project me-2 text-primary"></i>Live Proposal Pipeline</span>
                        <span class="badge badge-soft-teal">RPMS-2026</span>
                    </div>
                    <div class="d-flex flex-column gap-3">
                        <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">RPMS-2026-0001</div>
                                <div class="fw-semibold text-dark">Federated Learning for Medical Imaging</div>
                            </div>
                            <span class="badge badge-soft-primary">In Progress</span>
                        </div>
                        <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">RPMS-2026-0002</div>
                                <div class="fw-semibold text-dark">Genomic Variant Prioritization via GNNs</div>
                            </div>
                            <span class="badge badge-soft-success">Approved</span>
                        </div>
                        <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted fw-semibold">RPMS-2026-0004</div>
                                <div class="fw-semibold text-dark">Post-Quantum Lattice Key Exchange</div>
                            </div>
                            <span class="badge badge-soft-warning">Pending Review</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Platform Features -->
<section id="features" class="py-5 my-3">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-teal mb-2">Platform Capabilities</span>
            <h2 class="fw-bold" style="color:var(--rpms-navy);">Everything Needed for Academic Research Oversight</h2>
            <p class="text-muted mx-auto" style="max-width:620px;">Designed for transparency, accountability, and seamless collaboration between researchers, supervisors, and administrators.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-file-signature"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Structured Proposal Submission</h5>
                    <p class="text-muted small mb-0">Submit comprehensive proposals with abstracts, problem statements, objectives, methodology, and auto-generated <code>RPMS-YYYY-XXXX</code> identifiers.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-user-check"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Supervisor Review Workflow</h5>
                    <p class="text-muted small mb-0">Administrators assign domain supervisors who can approve, reject, or request modifications with structured written feedback.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-list-check"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Tasks &amp; Milestones</h5>
                    <p class="text-muted small mb-0">Break approved projects into prioritized tasks and milestones with start dates, deadlines, and automated overdue detection.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-folder-tree"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Project-Wise Document Vault</h5>
                    <p class="text-muted small mb-0">Upload PDFs, Word reports, CSV/XLSX datasets, and ZIP archives with strict MIME validation and role-gated downloads.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-bell"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Smart Notifications</h5>
                    <p class="text-muted small mb-0">Instant in-app alerts for new submissions, supervisor assignments, review decisions, approaching deadlines, and overdue tasks.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="rpms-card p-4 h-100">
                    <div class="feature-icon-box"><i class="fa-solid fa-chart-column"></i></div>
                    <h5 class="fw-bold" style="color:var(--rpms-navy);">Live Analytics Dashboards</h5>
                    <p class="text-muted small mb-0">Interactive Chart.js visualizations backed by real-time MySQL queries for project status, monthly trends, and role distribution.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section id="workflow" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-primary mb-2">End-to-End Lifecycle</span>
            <h2 class="fw-bold" style="color:var(--rpms-navy);">How RPMS Works</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="p-3 text-center">
                    <div class="step-number">1</div>
                    <h6 class="fw-bold">Submit Proposal</h6>
                    <p class="text-muted small">Researcher submits proposal details and supporting documents; system assigns a unique project ID.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-3 text-center">
                    <div class="step-number">2</div>
                    <h6 class="fw-bold">Assign Supervisor</h6>
                    <p class="text-muted small">Administrator reviews incoming proposals and assigns an appropriate faculty supervisor.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-3 text-center">
                    <div class="step-number">3</div>
                    <h6 class="fw-bold">Review &amp; Approve</h6>
                    <p class="text-muted small">Supervisor evaluates the proposal and approves, rejects, or requests modifications with feedback.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="p-3 text-center">
                    <div class="step-number">4</div>
                    <h6 class="fw-bold">Execute &amp; Complete</h6>
                    <p class="text-muted small">Researcher manages tasks, milestones, and papers while the supervisor monitors progress to completion.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- User Roles Overview -->
<section id="roles" class="py-5 my-3">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge badge-soft-teal mb-2">Role-Based Access</span>
            <h2 class="fw-bold" style="color:var(--rpms-navy);">Tailored Dashboards for Every Stakeholder</h2>
        </div>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="rpms-card p-4 h-100 border-top border-4" style="border-top-color:var(--rpms-navy) !important;">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-user-shield me-2 text-primary"></i>Administrator</h5>
                    <p class="text-muted small">Full institutional oversight: manage user accounts, activate/deactivate users, assign supervisors, and inspect system-wide analytics.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="rpms-card p-4 h-100 border-top border-4" style="border-top-color:var(--rpms-teal) !important;">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-flask me-2 text-teal"></i>Researcher</h5>
                    <p class="text-muted small">Submit and edit proposals, track approval status, organize tasks and milestones, upload research files, and respond to supervisor feedback.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="rpms-card p-4 h-100 border-top border-4 border-warning">
                    <h5 class="fw-bold mb-2"><i class="fa-solid fa-chalkboard-user me-2 text-warning"></i>Supervisor</h5>
                    <p class="text-muted small">Review assigned proposals, provide structured decisions and feedback, access project documents, and monitor researcher task progress.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 text-white" style="background:var(--rpms-navy-dark);">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <div class="small">
            <strong>RPMS</strong> — Research Project Management System | Academic Software Engineering Project
        </div>
        <div class="small text-secondary">
            &copy; <?= date('Y') ?> RPMS. All rights reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
