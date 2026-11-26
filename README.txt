INABANGA FUNERAL HOMES - folder layout restored
================================================
Install: copy this whole folder into C:\xampp\htdocs\ and open
  http://localhost/inabanga-funeral-system/login.php
(The folder name can be anything; the app detects its own URL path.)

Files that were NOT in the original flat ZIP and were written fresh:
  includes/footer.php, includes/sidebar.php, assets/css/style.css, assets/js/app.js
If your older folders contain the original versions, replace these four with them.

Still needed (not in the ZIP): the SQL import file for database "inabanga_funeral_db".
Import it in phpMyAdmin first, then run scripts/setup_admin.php once
(default admin / ChangeMe@2026).
