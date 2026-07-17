
</div><!-- /main-content -->

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebar-overlay').classList.toggle('show');
}
var btn = document.getElementById('btn-sidebar-toggle');
if (btn) btn.addEventListener('click', toggleSidebar);
var ov  = document.getElementById('sidebar-overlay');
if (ov)  ov.addEventListener('click', toggleSidebar);
</script>
<?= $scripts_extras ?? '' ?>
</body>
</html>
