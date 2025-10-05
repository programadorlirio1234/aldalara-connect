<?php

// Constantes da aplicação
define('APP_NAME', 'AldaLara Connect 2.0');
define('APP_VERSION', '2.0.0');

// Tipos de materiais permitidos
define('ALLOWED_MATERIAL_TYPES', ['PDF', 'VIDEO', 'SLIDE']);
define('ALLOWED_FILE_EXTENSIONS', ['pdf', 'mp4', 'pptx']);

// Configurações de gamificação
define('POINTS_PER_DOWNLOAD', 10);
define('POINTS_PER_QUIZ', 20); // Para futura implementação de quizzes

// Configurações de QR Code
define('QR_PREFIX', 'material_'); // Prefixo para dados do QR Code
define('QR_IMAGE_FORMAT', 'png');

// Configurações de sessão
define('SESSION_TOKEN_KEY', 'session_token');
define('SESSION_TIMEOUT', 1800); // 30 minutos em segundos

// Configurações de logging
define('LOG_DATE_FORMAT', 'Y-m-d H:i:s');

// Configurações de API
define('API_RATE_LIMIT', 100); // Limite de requisições por hora (futuro uso)

// Configurações de avatares
define('DEFAULT_AVATAR', 'assets/images/default_avatar.png');
define('ALLOWED_AVATAR_EXTENSIONS', ['jpg', 'jpeg', 'png']);
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024); // 2MB em bytes

?>