<?php
// Fill in your own details here
$firstName = 'FirstName';
$lastName  = 'LastName';
$program   = 'Diploma in Computing';
$semester  = 'Semester 5';
$studentId = '9050xxxxx';
?>
</main>
<footer class="site-footer">
  <p><strong><?= e(ORG_NAME) ?></strong> &middot; Electrical products &amp; money transfers you can trust</p>
  <p class="small">&copy; <?= e("$firstName $lastName, $program, $semester, $studentId, " . date('Y')) ?></p>
</footer>
<script>
// Mobile menu toggle
document.querySelector('.nav-toggle')?.addEventListener('click', function () {
  const open = document.body.classList.toggle('nav-open');
  this.setAttribute('aria-expanded', open);
});
// Ask before destructive actions
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('submit', function (ev) { if (!confirm(el.dataset.confirm)) ev.preventDefault(); });
});
</script>
</body>
</html>
