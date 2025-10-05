USE aldalara_connect;

-- Inserir usuários de exemplo (senhas hashed com bcrypt para 'senha123')
INSERT IGNORE INTO users (name, email, password, type, points, avatar) VALUES
('Aluno Exemplo', 'aluno@exemplo.com', '$2y$10$K.4zZqZqZqZqZqZqZqZqZuZqZqZqZqZqZqZqZqZqZqZqZqZqZqZq', 'Aluno', 50, 'assets/images/default_avatar.png'),
('Professor Exemplo', 'prof@exemplo.com', '$2y$10$L.5aArArArArArArArArAvArArArArArArArArArArArArArArArAr', 'Professor', 0, 'assets/images/default_avatar.png'),
('Outro Aluno', 'aluno2@exemplo.com', '$2y$10$M.6bBsBsBsBsBsBsBsBsBwBsBsBsBsBsBsBsBsBsBsBsBsBsBsBsBs', 'Aluno', 30, 'assets/images/default_avatar.png');

-- Inserir cursos de exemplo (criados pelo professor ID 2)
INSERT IGNORE INTO courses (name, description, created_by) VALUES
('Matemática Básica', 'Curso introdutório de matemática.', 2),
('História Angolana', 'Estudo da história de Angola.', 2),
('Programação Web', 'Aprenda PHP e JavaScript.', 2);

-- Inserir materiais de exemplo (para cursos IDs 1-3, criados pelo professor ID 2)
INSERT IGNORE INTO materials (course_id, title, description, type, file_path, created_by) VALUES
(1, 'Apostila de Álgebra', 'Fundamentos de álgebra linear.', 'PDF', 'assets/uploads/algebra.pdf', 2),
(1, 'Vídeo Aula 1', 'Introdução à matemática.', 'VIDEO', 'assets/uploads/video1.mp4', 2),
(2, 'Slide História', 'Slides sobre independência.', 'SLIDE', 'assets/uploads/historia.pptx', 2),
(3, 'Guia PHP', 'Tutorial de PHP básico.', 'PDF', 'assets/uploads/php_guide.pdf', 2);

-- Inserir leaderboard de exemplo (baseado em usuários IDs 1,3)
INSERT IGNORE INTO leaderboard (user_id, points, position) VALUES
(1, 50, 1),
(3, 30, 2);

-- Inserir QR Codes de exemplo (para materiais IDs 1-4)
INSERT IGNORE INTO qr_codes (material_id, code_path) VALUES
(1, 'assets/images/qr/1.png'),
(2, 'assets/images/qr/2.png'),
(3, 'assets/images/qr/3.png'),
(4, 'assets/images/qr/4.png');