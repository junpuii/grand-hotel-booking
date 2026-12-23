<?php
echo '  <script src="../assets/js/designbookmark-motion.js?v=';
echo filemtime(dirname(__DIR__, 2) . '/assets/js/designbookmark-motion.js'); echo <<<'HTML'
" defer></script>
  <script src="../assets/js/admin.js?v=
HTML;
echo filemtime(dirname(__DIR__, 2) . '/assets/js/admin.js'); echo <<<'HTML'
" defer></script>
</body>
</html>

HTML;
