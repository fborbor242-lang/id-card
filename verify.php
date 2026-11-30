<?php
require_once __DIR__ . '/config/config.php';
$queryId = trim((string) ($_GET['id'] ?? ''));
$result = null;
$searched = $queryId !== '';
$databaseError = null;
if ($searched) {
    try {
        $statement = db()->prepare(
            'SELECT c.certificate_id, c.recipient_name, c.certificate_title, c.organization_name,
                    c.issue_date, c.verification_status, t.template_name
             FROM certificates c INNER JOIN templates t ON t.id = c.template_id
             WHERE c.certificate_id = :certificate_id LIMIT 1'
        );
        $statement->execute(['certificate_id' => strtoupper($queryId)]);
        $result = $statement->fetch() ?: null;
    } catch (PDOException $error) {
        error_log('Certificate verification database error: ' . $error->getMessage());
        $databaseError = 'Verification is temporarily unavailable. Please try again later.';
    }
}
render_header('Verify a certificate');
?>
<section class="verify-wrap">
    <div class="verify-card">
        <span class="eyebrow">Blaze231 verification</span>
        <h1>Verify a certificate.</h1>
        <p>Enter the unique certificate ID or open this page from the QR code on a certificate to confirm its record.</p>
        <form class="verify-form" method="get" action="<?= e(url('verify.php')) ?>">
            <input name="id" maxlength="24" required placeholder="e.g. B231-AB12CD34EF" value="<?= e($queryId) ?>" aria-label="Certificate ID">
            <button class="button button-primary" type="submit">Verify ID</button>
        </form>
        <?php if ($databaseError !== null): ?>
            <div class="verify-result invalid"><h2>Unable to verify right now</h2><p><?= e($databaseError) ?></p></div>
        <?php elseif ($searched && $result === null): ?>
            <div class="verify-result invalid"><h2>Certificate not found</h2><p>No certificate with this ID exists in the official records.</p></div>
        <?php elseif ($result !== null): ?>
            <?php $isVerified = $result['verification_status'] === 'verified'; ?>
            <div class="verify-result <?= $isVerified ? '' : 'invalid' ?>">
                <h2><?= $isVerified ? 'Certificate verified' : 'Certificate revoked' ?></h2>
                <dl>
                    <dt>Status</dt><dd><?= $isVerified ? 'Valid and verified' : 'Revoked — this certificate is not valid' ?></dd>
                    <dt>Recipient</dt><dd><?= e($result['recipient_name']) ?></dd>
                    <dt>Certificate title</dt><dd><?= e($result['certificate_title']) ?></dd>
                    <dt>Organization</dt><dd><?= e($result['organization_name']) ?></dd>
                    <dt>Date of issue</dt><dd><?= e(date('F j, Y', strtotime($result['issue_date']))) ?></dd>
                    <dt>Certificate ID</dt><dd><?= e($result['certificate_id']) ?></dd>
                </dl>
                <?php if ($isVerified): ?><div class="download-row"><a href="<?= e(url('download.php?id=' . rawurlencode($result['certificate_id']))) ?>">Download certificate PDF</a></div><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php render_footer(); ?>
