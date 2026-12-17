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

## Árvore

```
NaMesa
   │   .gitignore
   │   .htaccess
   │   composer.json
   │   composer.lock
   │   index.php
   │   namesa.sql
   │   Readme.md
   │   Reserva Zan.drawio
   │   
   ├───database
   │       migracao_v2.sql
   │       schema.sql
   │       
   ├───public
   │   │   cadastro.php
   │   │   checkin.php
   │   │   comanda.php
   │   │   configuracoes.php
   │   │   impressora.php
   │   │   login.php
   │   │   logout.php
   │   │   
   │   ├───assets
   │   │   ├───css
   │   │   │       style.css
   │   │   │       
   │   │   ├───img
   │   │   │       logonamesa.jpeg
   │   │   │       NaMesa.png
   │   │   │       
   │   │   ├───js
   │   │   │       app.js
   │   │   │       
   │   │   └───uploads
   │   │           .htaccess
   │   │           logo_empresa.png
   │   │           
   │   └───reservas
   │           atualizar.php
   │           nova.php
   │           reserva.php
   │           status.php
   │           
   ├───sql
   ├───src
   │   ├───config
   │   │       config.example.php
   │   │       database.php
   │   │       flash.php
   │   │       init.php
   │   │       
   │   └───helpers
   │           comanda.php
   │           funcoes.php
   │           validacao.php
   │           
   ├───vendor
   │   │   autoload.php
   │   │   
   │   ├───composer
   │   │       autoload_classmap.php
   │   │       autoload_namespaces.php
   │   │       autoload_psr4.php
   │   │       autoload_real.php
   │   │       autoload_static.php
   │   │       ClassLoader.php
   │   │       installed.json
   │   │       installed.php
   │   │       InstalledVersions.php
   │   │       LICENSE
   │   │       platform_check.php
   │   │       
   │   └───mike42
   │       └───escpos-php
   │           │   .coveralls.yml
   │           │   .gitignore
   │           │   .travis.yml
   │           │   autoload.php
   │           │   composer.json
   │           │   composer.lock
   │           │   CONTRIBUTING.md
   │           │   CONTRIBUTORS.md
   │           │   LICENSE.md
   │           │   phpunit.xml
   │           │   README.md
   │           │   
   │           ├───doc
   │           │       escpos.doxyfile
   │           │       FAQ.md
   │           │       Makefile
   │           │       
   │           ├───example
   │           │   │   barcode.php
   │           │   │   bit-image.php
   │           │   │   character-encodings-with-images.php
   │           │   │   character-encodings.php
   │           │   │   character-tables.php
   │           │   │   customer-display.php
   │           │   │   demo.php
   │           │   │   graphics.php
   │           │   │   margins-and-spacing.php
   │           │   │   pdf417-code.php
   │           │   │   print-from-html.php
   │           │   │   print-from-pdf.php
   │           │   │   qr-code.php
   │           │   │   rawbt-receipt.html
   │           │   │   rawbt-receipt.php
   │           │   │   README.md
   │           │   │   receipt-with-logo.php
   │           │   │   text-size.php
   │           │   │   
   │           │   ├───interface
   │           │   │       cups.php
   │           │   │       ethernet.php
   │           │   │       linux-usb.php
   │           │   │       README.md
   │           │   │       smb.php
   │           │   │       windows-lpt.php
   │           │   │       windows-usb.php
   │           │   │       
   │           │   ├───resources
   │           │   │       character-encoding-test-strings.inc
   │           │   │       document.html
   │           │   │       document.odt
   │           │   │       document.pdf
   │           │   │       document.z
   │           │   │       escpos-php-small.png
   │           │   │       escpos-php.png
   │           │   │       rawbtlogo.png
   │           │   │       tulips.png
   │           │   │       tux.png
   │           │   │       
   │           │   └───specific
   │           │           123-code128-barcode.php
   │           │           141-custom-command.php
   │           │           148-data-uri.php
   │           │           235-get-data.php
   │           │           29-latvian-star-tup592.php
   │           │           32-german-tm-t20-ii-custom-command.php
   │           │           33-spanish-seypos-prp-300.php
   │           │           37-chinese.php
   │           │           39-currency-symbols.php
   │           │           44-pound-symbol-star-tsp650.php
   │           │           50-P-822D-greek.php
   │           │           54-gfx-sidebyside.php
   │           │           6-arabic-epos-tep-220m.php
   │           │           62-greek-symbol-swap.php
   │           │           68-redblack.php
   │           │           97-dithering.php
   │           │           README.md
   │           │           
   │           ├───src
   │           │   └───Mike42
   │           │       └───Escpos
   │           │           │   CapabilityProfile.php
   │           │           │   CodePage.php
   │           │           │   EscposImage.php
   │           │           │   GdEscposImage.php
   │           │           │   ImagickEscposImage.php
   │           │           │   NativeEscposImage.php
   │           │           │   Printer.php
   │           │           │   
   │           │           ├───CapabilityProfiles
   │           │           │       DefaultCapabilityProfile.php
   │           │           │       EposTepCapabilityProfile.php
   │           │           │       P822DCapabilityProfile.php
   │           │           │       SimpleCapabilityProfile.php
   │           │           │       StarCapabilityProfile.php
   │           │           │       
   │           │           ├───Devices
   │           │           │       AuresCustomerDisplay.php
   │           │           │       
   │           │           ├───PrintBuffers
   │           │           │   │   EscposPrintBuffer.php
   │           │           │   │   ImagePrintBuffer.php
   │           │           │   │   PrintBuffer.php
   │           │           │   │   
   │           │           │   └───cache
   │           │           │           Characters-default.ser.z
   │           │           │           Characters-OCD-300.ser.z
   │           │           │           Characters-P822D.ser.z
   │           │           │           Characters-POS-5890.ser.z
   │           │           │           Characters-simple.ser.z
   │           │           │           Characters-SP2000.ser.z
   │           │           │           Characters-TEP-200M.ser.z
   │           │           │           
   │           │           ├───PrintConnectors
   │           │           │       ApiPrintConnector.php
   │           │           │       CupsPrintConnector.php
   │           │           │       DummyPrintConnector.php
   │           │           │       FilePrintConnector.php
   │           │           │       NetworkPrintConnector.php
   │           │           │       PrintConnector.php
   │           │           │       RawbtPrintConnector.php
   │           │           │       UriPrintConnector.php
   │           │           │       WindowsPrintConnector.php
   │           │           │       
   │           │           └───resources
   │           │                   capabilities.json
   │           │                   
   │           └───test
   │               │   bootstrap.php
   │               │   
   │               ├───integration
   │               │   │   ExampleTest.php
   │               │   │   
   │               │   └───resources
   │               │       └───output
   │               │               barcode.bin
   │               │               bit-image.bin
   │               │               character-encodings.bin
   │               │               character-tables.bin
   │               │               demo.bin
   │               │               graphics.bin
   │               │               margins-and-spacing.bin
   │               │               pdf417-code.bin
   │               │               qr-code.bin
   │               │               receipt-with-logo.bin
   │               │               text-size.bin
   │               │               
   │               └───unit
   │                   │   AuresCustomerDisplayTest.php
   │                   │   CapabilityProfileTest.php
   │                   │   CodePageTest.php
   │                   │   CupsPrintConnectorTest.php
   │                   │   EscposImageTest.php
   │                   │   EscposPrintBufferTest.php
   │                   │   EscposTest.php
   │                   │   FilePrintConnectorTest.php
   │                   │   GdEscposImageTest.php
   │                   │   ImagickEscposImageTest.php
   │                   │   LegacyCapabilityProfileTest.php
   │                   │   UriPrintConnectorTest.php
   │                   │   WindowsPrintConnectorTest.php
   │                   │   
   │                   └───resources
   │                           black_transparent.gif
   │                           black_transparent.png
   │                           black_white.bmp
   │                           black_white.gif
   │                           black_white.jpg
   │                           black_white.png
   │                           black_white_tall.png
   │                           canvas_black.bmp
   │                           canvas_black.gif
   │                           canvas_black.jpg
   │                           canvas_black.png
   │                           canvas_white.bmp
   │                           canvas_white.gif
   │                           canvas_white.jpg
   │                           canvas_white.png
   │                           demo.php
   │                           doc.pdf
   │                           
   └───views
      ├───comanda
      │       comanda.php
      │       
      ├───layout
      │       footer.php
      │       header.php
      │       navbar.php
      │       
      └───reservas
               form.php
            
```
