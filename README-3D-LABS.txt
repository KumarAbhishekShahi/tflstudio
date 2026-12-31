Leap Discovery Studio - 3D Discovery Labs update (15 Nov 2026)

HOW TO INSTALL
Upload the contents of this "studio" folder over your existing studio folder on the server (cPanel File Manager or FTP),
keeping the same paths. config.php, data/ and .htaccess are NOT in this package and are not touched.
No database change is needed: lab scores use the existing scores and plays tables.

NEW FILES
  labs.php                          the 3D Labs page (virtual studio tour + six labs)
  assets/css/labs.css               styles for the page and the full-screen lab shell
  assets/js/labs/core.js            3D engine (camera, picking, room, sound)
  assets/js/labs/main.js            missions, stars, XP, Lab Notebook, score saving
  assets/js/labs/hub.js             the 3D studio with five zones
  assets/js/labs/<lab>.js           shadow-theatre, marble-run, circuit-bench, line-robot, robot-arm, ai-sorter
  assets/vendor/three/three.min.js  three.js r187 (MIT licence, LICENSE alongside), served from your own site

CHANGED FILES
  inc/content.php   adds the LABS list, game_def() helper, one roadmap line
  inc/layout.php    "3D Labs" in the top menu and footer; loads labs.css on the labs page
  inc/art.php       art_lab() thumbnails
  api.php           play / save_score / leaderboard accept lab ids (max 300 per lab)
  admin.php         shows lab names in the plays and scores tables
  leaderboard.php   labs appear in the game picker, marked "(3D lab)"
  index.php         teaser section + hero chip
  kids.php          banner above the Arcade
  parents.php       call-out under the floor plan

TO EDIT TEXT
  Lab names, descriptions and the "in the real studio" wording: inc/content.php (LABS).
  Mission goals, hints and discovery facts: the "missions" list at the bottom of each assets/js/labs/<lab>.js.
