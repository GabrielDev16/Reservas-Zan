<?php
// ------------------------------------------------------------------
// MODELO de configuração.
// Copie este arquivo para "config.php" (na mesma pasta) e ajuste.
// O config.php NÃO vai para o Git (está no .gitignore), porque
// guarda a senha do banco de cada ambiente (seu PC, o servidor do Zan).
// Sem config.php, o sistema usa os valores padrão do XAMPP.
// ------------------------------------------------------------------
return [
    // banco de dados
    'db_host' => 'localhost',
    'db_nome' => 'namesa',
    'db_usuario' => 'root',
    'db_senha' => '',

    // endereço base do sistema. Deixe null para detectar sozinho.
    // Só preencha se os links quebrarem, ex.: '/namesa/' ou '/'
    'base_url' => null,

    // true mostra os erros do PHP na tela (use só no seu PC)
    'debug' => false,
];
