<?php
require_once dirname(__DIR__) . '/config/config.php';
require_admin();
$pdo = db();
$actionError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'certificate_status') {
            $certificateId = (int) ($_POST['certificate_row_id'] ?? 0);
            $status = (string) ($_POST['status'] ?? '');
            if ($certificateId < 1 || !in_array($status, ['verified', 'revoked'], true)) {
                throw new RuntimeException('Choose a valid certificate and status.');
            }
            $statement = $pdo->prepare('UPDATE certificates SET verification_status = :status WHERE id = :id');
            $statement->execute(['status' => $status, 'id' => $certificateId]);
            flash('success', 'Certificate status updated.');
        } elseif ($action === 'template_status') {
            $templateId = (int) ($_POST['template_row_id'] ?? 0);
            $available = (int) ($_POST['is_active'] ?? -1);
            if ($templateId < 1 || !in_array($available, [0, 1], true)) {
                throw new RuntimeException('Choose a valid template availability setting.');
            }
            $statement = $pdo->prepare('UPDATE templates SET is_active = :available WHERE id = :id');
            $statement->execute(['available' => $available, 'id' => $templateId]);
            flash('success', 'Template availability updated.');
        } elseif ($action === 'user_role') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $role = (string) ($_POST['role'] ?? '');
            if ($userId < 1 || !in_array($role, ['admin', 'user'], true) || $userId === (int) $_SESSION['admin_id']) {
                throw new RuntimeException('You cannot change your own administrator role.');
            }
            $statement = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
            $statement->execute(['role' => $role, 'id' => $userId]);
            flash('success', 'User role updated.');
        } else {
            throw new RuntimeException('That dashboard action is not available.');
        }
        header('Location: ' . url('admin/index.php') . (!empty($_GET['q']) ? '?q=' . rawurlencode((string) $_GET['q']) : ''));
        exit;
    } catch (PDOException $error) {
        error_log('Administrator action database error: ' . $error->getMessage());
        $actionError = 'The requested change could not be saved. Please try again.';
    } catch (RuntimeException $error) {
        $actionError = $error->getMessage();
    }
}

$query = trim((string) ($_GET['q'] ?? ''));
$counts = $pdo->query(
    'SELECT COUNT(*) AS certificates,
            SUM(CASE WHEN verification_status = "verified" THEN 1 ELSE 0 END) AS verified
     FROM certificates'
)->fetch();
$templateCount = $pdo->query('SELECT COUNT(*) AS total FROM templates WHERE is_active = 1')->fetchColumn();
$typeCount = $pdo->query('SELECT COUNT(*) AS total FROM certificate_types WHERE is_active = 1')->fetchColumn();
if ($query !== '') {
    $statement = $pdo->prepare(
        'SELECT c.id, c.certificate_id, c.recipient_name, c.certificate_title, c.organization_name, c.issue_date,
                c.verification_status, t.template_name, ct.type_name
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         LEFT JOIN certificate_types ct ON ct.id = c.certificate_type_id
         WHERE c.certificate_id LIKE :query OR c.recipient_name LIKE :query OR c.organization_name LIKE :query
         ORDER BY c.created_at DESC LIMIT 100'
    );
    $statement->execute(['query' => '%' . $query . '%']);
    $certificates = $statement->fetchAll();
} else {
    $certificates = $pdo->query(
        'SELECT c.id, c.certificate_id, c.recipient_name, c.certificate_title, c.organization_name, c.issue_date,
                c.verification_status, t.template_name, ct.type_name
         FROM certificates c INNER JOIN templates t ON t.id = c.template_id
         LEFT JOIN certificate_types ct ON ct.id = c.certificate_type_id
         ORDER BY c.created_at DESC LIMIT 100'
    )->fetchAll();
}
$templates = $pdo->query('SELECT id, template_code, template_name, category, orientation, is_active FROM templates ORDER BY id')->fetchAll();
$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY id')->fetchAll();
render_header('Administrator dashboard');
?>
<div class="admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">Blaze231 administration</span><h1>Welcome, <?= e($_SESSION['admin_name'] ?? 'Administrator') ?></h1></div>
        <div class="admin-actions"><a class="button button-outline button-small" href="<?= e(url('admin/types.php')) ?>">Certificate types</a><a class="button button-outline button-small" href="<?= e(url('admin/templates.php')) ?>">Templates and palettes</a><form method="post" action="<?= e(url('logout.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="button button-outline button-small" type="submit">Sign out</button></form></div>
    </div>
    <?php if ($actionError !== null): ?><div class="flash flash-error" role="alert"><?= e($actionError) ?></div><?php endif; ?>
    <div class="stats-grid">
        <article class="stat-card"><span>Total certificates</span><strong><?= (int) ($counts['certificates'] ?? 0) ?></strong></article>
        <article class="stat-card"><span>Verified certificates</span><strong><?= (int) ($counts['verified'] ?? 0) ?></strong></article>
        <article class="stat-card"><span>Available templates</span><strong><?= (int) $templateCount ?></strong></article>
        <article class="stat-card"><span>Active certificate types</span><strong><?= (int) $typeCount ?></strong></article>
    </div>
    <section class="panel">
        <div class="admin-filters">
            <form method="get" action="<?= e(url('admin/index.php')) ?>" style="display:flex;gap:8px;width:100%">
                <input type="search" name="q" value="<?= e($query) ?>" placeholder="Search certificate ID, recipient, or organization" aria-label="Search certificates" style="flex:1">
                <button class="button button-primary button-small" type="submit">Search</button>
            </form>
        </div>
        <div class="table-wrap">
            <?php if ($certificates === []): ?>
                <div class="admin-empty">No certificates found<?= $query !== '' ? ' for this search' : ' yet' ?>.</div>
            <?php else: ?>
                <table class="admin-table"><thead><tr><th>Certificate ID</th><th>Recipient</th><th>Certificate title</th><th>Type</th><th>Organization</th><th>Template</th><th>Issue date</th><th>Status</th><th>Manage</th></tr></thead><tbody>
                    <?php foreach ($certificates as $certificate): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/certificate.php?id=' . (int) $certificate['id'])) ?>"><?= e($certificate['certificate_id']) ?></a></td>
                            <td><?= e($certificate['recipient_name']) ?></td><td><?= e($certificate['certificate_title']) ?></td><td><?= e($certificate['type_name'] ?? 'Legacy certificate') ?></td><td><?= e($certificate['organization_name']) ?></td>
                            <td><?= e($certificate['template_name']) ?></td><td><?= e($certificate['issue_date']) ?></td>
                            <td><span class="status-pill <?= $certificate['verification_status'] === 'revoked' ? 'revoked' : '' ?>"><?= e(ucfirst($certificate['verification_status'])) ?></span></td>
                            <td><form class="inline-form" method="post" action="<?= e(url('admin/index.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="certificate_status"><input type="hidden" name="certificate_row_id" value="<?= (int) $certificate['id'] ?>"><input type="hidden" name="status" value="<?= $certificate['verification_status'] === 'verified' ? 'revoked' : 'verified' ?>"><button class="button button-outline button-small" type="submit"><?= $certificate['verification_status'] === 'verified' ? 'Revoke' : 'Restore' ?></button></form></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table>
            <?php endif; ?>
        </div>
    </section>

    <h2 class="admin-section-title">Template availability</h2>
    <section class="panel table-wrap">
        <table class="admin-table"><thead><tr><th>Template</th><th>Collection</th><th>Orientation</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($templates as $template): ?>
                <tr><td><?= e($template['template_name']) ?></td><td><?= e($template['category']) ?></td><td><?= e(ucfirst($template['orientation'])) ?></td><td><?= $template['is_active'] ? 'Available' : 'Hidden' ?></td>
                    <td><form class="inline-form" method="post" action="<?= e(url('admin/index.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="template_status"><input type="hidden" name="template_row_id" value="<?= (int) $template['id'] ?>"><input type="hidden" name="is_active" value="<?= $template['is_active'] ? 0 : 1 ?>"><button class="button button-outline button-small" type="submit"><?= $template['is_active'] ? 'Hide' : 'Enable' ?></button></form></td></tr>
            <?php endforeach; ?>
        </tbody></table>
    </section>

    <h2 class="admin-section-title">Administrator accounts</h2>
    <section class="panel table-wrap">
        <table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($users as $user): ?>
                <tr><td><?= e($user['name']) ?></td><td><?= e($user['email']) ?></td><td><?= e(ucfirst($user['role'])) ?></td><td><?= e($user['created_at']) ?></td><td>
                    <?php if ((int) $user['id'] !== (int) $_SESSION['admin_id']): ?>
                        <form class="inline-form" method="post" action="<?= e(url('admin/index.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="user_role"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"><input type="hidden" name="role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>"><button class="button button-outline button-small" type="submit"><?= $user['role'] === 'admin' ? 'Remove admin role' : 'Make administrator' ?></button></form>
                    <?php else: ?>Current account<?php endif; ?>
                </td></tr>
            <?php endforeach; ?>
        </tbody></table>
    </section>
</div>
<?php render_footer(); ?>
