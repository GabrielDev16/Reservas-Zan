# Reservas Zan Sushi · NaMesa

Sistema de reservas do Zan: painel do dia, check-in na recepção e comanda impressa.

## Rodar no seu PC (XAMPP)
1. Coloque a pasta em `C:\xampp\htdocs\namesa`.
2. Banco já existe? Rode `database/migracao_v2.sql` no DBeaver (faça backup antes).
   Banco novo? Rode `database/schema.sql`.
3. Abra `http://localhost/namesa/`.

## Colocar no ar (hospedagem)
1. Crie o banco MySQL no painel da hospedagem e rode `database/schema.sql`.
   Para levar os dados atuais: no DBeaver, exporte (Dump) o banco local e importe no servidor.
2. Copie `src/config/config.example.php` para `src/config/config.php` e preencha
   host, nome, usuário e senha do banco do servidor.
3. Envie todos os arquivos (incluindo `vendor/` e os `.htaccess`).
4. Ative o HTTPS (SSL grátis) no painel da hospedagem.
5. Abra o site: se não houver usuário, aparece "Criar o primeiro acesso" (gerente).
   Depois disso, novos usuários só são criados por quem está logado.
6. Teste: abrir `https://seusite/src/config/` deve dar **403 Proibido**.

## Impressão
- **Pelo navegador** (funciona em qualquer hospedagem): instale a térmica no PC da
  recepção como impressora padrão e use "Imprimir pelo navegador" na comanda.
- **Impressora de rede** (IP:9100): só funciona se o servidor estiver na mesma rede
  da impressora (ex.: sistema rodando num PC dentro do restaurante).

## Estrutura
- `public/` telas (login, reservas, check-in, comanda, impressora, dados da loja)
- `src/config/` configuração, sessão, banco · `src/helpers/` funções, validação, comanda
- `views/` layout e partes reaproveitadas · `database/` SQL
