<style>
.bid-footer{width:min(100% - 36px,1400px);margin:32px auto 0;padding:20px 0;border-top:1px solid currentColor;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;color:inherit;font-size:.875rem}
.bid-footer p{margin:0}
.bid-footer .app-legal-links{display:flex;gap:16px;flex-wrap:wrap}
.bid-footer a{color:inherit;text-underline-offset:3px}
.bid-footer a:focus-visible{outline:2px solid currentColor;outline-offset:4px}
</style>
<footer class="bid-footer">
    <p>&copy; <?= date('Y') ?> Beyond Imagination Technology</p>
    <nav class="app-legal-links" aria-label="Beyond ID legal information">
        <a href="/beyond-id/auth/privacy.php">Privacy</a>
        <a href="/beyond-id/auth/terms.php">Terms</a>
    </nav>
</footer>
