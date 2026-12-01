# 🚀 Guia de Instalação - Do Zero Absoluto

> Você baixou o ZIP do **Tecplay DayZ Website Template** e não sabe por onde começar?
> Tá no lugar certo. Vamos do passo 1.

**Tempo total estimado:** de 40 minutos a 1h30, contando criar o banco e subir os arquivos.
**Conhecimento necessário:** saber mexer no painel da hospedagem e num programa de FTP.
O passo que mais dá trabalho é o Passo 2 (onde cada pasta vai). Leia ele com calma:
é ali que quase todo problema de instalação nasce.

---

## ⚠️ LEIA PRIMEIRO - Licença e Suporte (importante)

Este Template é **GRATUITO**. Você pode baixar, instalar e usar livremente no SEU servidor DayZ. Mas tem regras importantes que você precisa saber **ANTES** de instalar:

### ✅ O que VOCÊ PODE fazer

- Instalar em quantos servidores DayZ **próprios** quiser
- Modificar o código (PHP/JS/CSS) pra suas necessidades
- Customizar logo, cores, textos, imagens
- Indicar o site oficial da Tecplay pra outros baixarem

### ❌ O que VOCÊ NÃO PODE fazer (PROIBIDO POR LEI)

- **VENDER, REVENDER ou COBRAR** por este Template (modificado ou não)
- Publicar o código em repositório público (GitHub público, paste sites, etc)
- Remover créditos da Tecplay nos arquivos
- Usar o nome ou marca "Tecplay" sem autorização

> 🚨 **A venda não autorizada é CRIME** previsto no **Art. 184, §2º do Código Penal** (reclusão de 2 a 4 anos + multa) e na **Lei 9.609/98 Art. 12** (Lei do Software).
>
> **Identificada a venda**, o infrator será:
> 1. Denunciado às autoridades competentes (representação criminal)
> 2. Acionado civilmente por perdas e danos
> 3. **EXPOSTO PUBLICAMENTE** nos canais oficiais Tecplay e na comunidade DayZ
>
> Leia o `LICENSE.txt` completo antes de qualquer coisa.

### 🛠️ Sobre SUPORTE TÉCNICO

- **Versão ORIGINAL (sem modificações):** suporte disponível mediante plano contratado.
  Planos e preços em **https://tecplay.inf.br/suporte/**

- **Versão MODIFICADA (você editou o código):** SEM SUPORTE da Tecplay. Você é responsável por
  suas próprias modificações.

- **Quer uma nova funcionalidade?** Clientes com plano de suporte ativo podem abrir ticket
  sugerindo. Sugestões aprovadas entram no roadmap das próximas versões.

- **Quer customização sob demanda?** (algo só pra você, fora do template padrão):
  serviço pago em **https://tecplay.inf.br/servicos/#web**

---

## 📋 Antes de começar - checklist

- [ ] Você baixou e extraiu o ZIP do template
- [ ] Você tem (ou vai contratar) uma hospedagem web com PHP 8.0+ e MySQL
- [ ] Você tem (ou vai contratar) um domínio (ex: `meuservidor.com.br`)
- [ ] Você tem uma conta no Mercado Pago (opcional - pode configurar depois)

---

## 🌐 Passo 0 - Hospedagem (se você ainda não tem)

Você pode usar **qualquer hospedagem com PHP 8.0+ e MySQL**. Nossa recomendação pra quem está começando:

### Hostinger (recomendado, opcional)

Plano básico já funciona. **Use este link de afiliado se quiser apoiar o projeto Tecplay**: você paga o mesmo, mas a gente recebe uma comissão:

🔗 **https://www.hostinger.com/br?REFERRALCODE=ITGTECPLANYS**

Plano sugerido: **Premium ou superior** (suporta o tráfego de um servidor DayZ médio).

### Outras opções

KingHost, Locaweb, HostGator, UolHost, ou qualquer hospedagem que tenha:
- PHP 8.0 ou mais novo, com as correções de segurança em dia (8.2.35, 8.3.36, 8.4.27, 8.5.12 ou mais novo, ou build
  da hospedagem de 21/10/2026 em diante)
- MySQL 5.7+ ou MariaDB 10.3+
- Acesso via cPanel ou similar
- Suporte a `.htaccess` (Apache)

---

## 🗄️ Passo 1 - Criar a database MySQL

1. Acesse o **cPanel** da sua hospedagem (link e senha vêm no e-mail de boas-vindas)
2. Procure pela seção **"Banco de Dados"** ou **"MySQL"**
3. Clique em **"Criar nova database"** ou **"MySQL Databases"**
4. Preencha:
   - **Nome da database:** algo como `meusite_dayz` (anote!)
   - **Usuário:** crie um novo (anote!)
   - **Senha:** anote!
5. **IMPORTANTE:** dê permissão **ALL PRIVILEGES** ao usuário sobre a database criada

> 💾 No final você deve ter anotado **4 coisas**: host (geralmente `localhost`), nome da database, usuário e senha. Vai usar daqui a pouco.

---

## 📤 Passo 2 - Subir os arquivos pro servidor

Você pode usar **FTP** (recomendado, FileZilla é grátis) ou o **Gerenciador de Arquivos do cPanel**.

### Estrutura importante

O template tem essa estrutura:

```
DayZWebsite/        ← o que você baixou e extraiu
├── public/         ← SÓ O CONTEÚDO daqui vai pra dentro do public_html
├── src/            ← um nível ACIMA do public_html
├── views/          ← um nível ACIMA do public_html
├── lang/           ← um nível ACIMA do public_html
├── config/         ← um nível ACIMA do public_html
├── migrations/     ← um nível ACIMA do public_html
├── cli/            ← um nível ACIMA do public_html (é ela que atualiza o site depois)
├── storage/        ← um nível ACIMA do public_html
├── schema.sql      ← um nível ACIMA do public_html
└── README.md, LICENSE.txt, ...
```

### Cenário A: hospedagens onde o `public_html` é fixo (Hostinger, KingHost, Locaweb)

> ⚠️ **Leia isto antes de arrastar qualquer arquivo.** A regra abaixo vale sempre, mas
> **o caminho muda de conta pra conta** na mesma hospedagem. Não presuma, olhe.

**A regra que nunca muda, e é a única que importa:**

1. O `install.php` tem que ficar **direto dentro da pasta pública**, nunca dentro de outra pasta
2. `src/ views/ lang/ config/ migrations/ cli/ storage/ schema.sql` ficam **na pasta que CONTÉM a pasta pública**

**Suba o CONTEÚDO das pastas, nunca as pastas em si.** Se você arrastar a pasta `public`
inteira, vai virar `public_html/public/` e o site não sobe. Mesma coisa se arrastar a pasta
`DayZWebsite` inteira.

> **Plano B, quando a hospedagem não deixa nada fora da pasta pública** (algumas contas
> compartilhadas): suba o projeto inteiro DENTRO da pasta pública, mantendo a pasta `public/`, e
> junto o arquivo `.htaccess` que fica na raiz do template. Ele manda todo acesso para `public/`,
> então `config/`, `src/` e `storage/` não ficam visíveis pela internet. Precisa de `mod_rewrite`
> ligado (o padrão da Hostinger). Depois de subir, confira: `seudominio.com/config/config.php`
> tem que dar página de erro do site, nunca o conteúdo do arquivo.

#### Passo 1: descubra onde fica a sua pasta pública

Conecte no FTP e olhe o que aparece. Na Hostinger existem **dois layouts diferentes**:

**Layout 1 - conta sem domínio próprio (subdomínio de teste):** o login já mostra o `public_html`.

```
/                                 ← onde o FTP te deixa
├── public_html/                  ← a pasta pública
└── (outros arquivos da conta)
```
A pasta que contém a pública é a **própria raiz** `/`.

**Layout 2 - conta com domínio próprio (o mais comum em cliente real):** existe uma pasta
`domains/` no meio.

```
/                                 ← onde o FTP te deixa
└── domains/
    └── SEUDOMINIO.com/           ← É ESTA que contém a pública
        ├── public_html/          ← a pasta pública
        └── DO_NOT_UPLOAD_HERE
```
A pasta que contém a pública é **`/domains/SEUDOMINIO.com/`**, e **não** a raiz do FTP.

> 📌 A Hostinger cria um arquivo chamado `DO_NOT_UPLOAD_HERE` dentro de
> `domains/SEUDOMINIO.com/`. Ele avisa pra você não colocar ali os arquivos **do site**
> (esses vão em `public_html`). As pastas privadas do template (`src/`, `views/`, ...)
> vão ali sim, porque elas **precisam** ficar fora do alcance da web. Pode ignorar o aviso
> pra elas.

#### Passo 2: suba

- **Conteúdo de `public/`** (index.php, install.php, update.php, .htaccess, assets/, api/) → dentro de `public_html/`
- **Todo o resto** (src/, views/, lang/, config/, migrations/, **cli/**, storage/, schema.sql) → na pasta que contém o `public_html` (a que você descobriu no passo 1)

> 🚨 **Não esqueça a pasta `cli/`.** Sem ela os dados de exemplo não são criados e, pior,
> você não consegue rodar `php cli/migrate.php` pra atualizar o site nas próximas versões.

Resultado no **Layout 2** (conta com domínio próprio):

```
/domains/SEUDOMINIO.com/
├── public_html/                  ← document root (acessível pela web)
│   ├── index.php
│   ├── install.php
│   ├── .htaccess
│   ├── assets/
│   └── api/
├── src/                          ← protegido (sem acesso web)
├── views/
├── lang/
├── config/
├── migrations/
├── cli/
├── storage/
└── schema.sql
```

No **Layout 1** é a mesma coisa, trocando `/domains/SEUDOMINIO.com/` pela raiz `/`.

#### Passo 3: confira antes de abrir o instalador

Se qualquer um destes for verdade, **está errado** e o site não vai funcionar:

- [ ] existe uma pasta `public` **dentro** do `public_html` → mova o conteúdo dela pra cima e apague a pasta
- [ ] existe uma pasta com o nome do template (ex: `DayZWebsite`) ao lado do `public_html` → mova o conteúdo dela pra cima e apague a pasta
- [ ] o `install.php` só abre em `seudominio.com/public/install.php` → ele deveria abrir em `seudominio.com/install.php`
- [ ] **não existe** a pasta `cli/` ao lado de `src/` → suba ela (o instalador avisa, mas confira)

> Se você errar mesmo assim, tudo bem: o `install.php` detecta esses dois casos e te diz
> exatamente o que mover, com o nome da pasta que ele encontrou. Ele **não** manda reenviar
> tudo, porque os arquivos já estão lá.

### Cenário B: VPS ou hospedagem onde você controla o document root

Aponte o document root direto pra pasta `public/` do template. Outros diretórios ficam num nível acima.

---

## ⚙️ Passo 3 - Rodar o instalador (parte mágica)

1. Abra o navegador
2. Acesse: **`https://seudominio.com.br/install.php`**
3. Você vai ver o instalador dividido em **5 etapas**, com uma barra de progresso no topo. Os campos são estes:

### Card 1: Site
- **Nome do site:** algo como "MEU DAYZ" ou "[NOME] Server"
- **Tagline:** uma frase curta pra hero (ex: "Sobreviva. Construa. Domine.")
- **URL completa:** `https://seudominio.com.br`

### Card 2: Banco de Dados MySQL
Use as 4 informações que você anotou no Passo 1:
- **Host:** geralmente `localhost`
- **Database:** o nome que você criou
- **Usuário:** o que você criou
- **Senha:** a que você definiu

> 💡 Clique em **"Testar conexão agora"** antes de seguir. Ele diz na hora se conectou, qual
> a versão do MySQL e se o banco está vazio. Erro de banco é a falha nº 1 da instalação, e
> assim você descobre antes de preencher o resto.

### Card 3: Admin do Painel
- **Usuário:** sugestão: `admin`
- **E-mail:** opcional, pra contato
- **Senha:** mínimo 8 caracteres, **NÃO** use senhas óbvias
- **Confirmar senha:** repita

> 🛡 **Papéis (RBAC):** o usuário do install nasce como `super_admin` (acesso total). Depois você cria os outros membros da equipe em `Admin → Equipe` escolhendo o papel:
> - **finance**: só compras/pacotes/cupons (financeiro)
> - **support**: só atende jogadores e modera reviews (não vê valor financeiro)
> - **editor**: só conteúdo do site (páginas, galeria, anúncios)

### Card 4: AGENT_TOKEN
O wizard **já gera um token aleatório forte** (48 caracteres). Tem os botões **Copiar** e **Gerar outra** do lado. Anote esse token: você vai precisar dele depois pra configurar o `tecplay-agent.exe` e a integração Sparda.

### Card 5: Mercado Pago
**Opcional agora.** Pode deixar vazio se ainda não tem conta MP - você configura depois pelo painel admin. Se já tem:
- **Access Token:** começa com `TEST-` (testes) ou `APP_USR-` (produção)
- **Webhook Secret:** opcional, mas recomendado em produção

### Card 6: CFTools (opcional)
**Habilita o ranking de gameplay** (kills, zumbis, K/D, tempo online) **e a entrega das caixas/lootboxes dentro do jogo.** Pode deixar vazio agora e preencher depois em **Admin → Configurações → 🎮 Integração CFTools**. Se já tem: cole o **Application ID**, o **Secret** (de `developer.cftools.cloud`) e o **Server API ID** (do painel do servidor em `app.cftools.cloud`). Detalhes na seção "Ativar leaderboard" do `README.md`. **Sem CFTools:** o `/ranking` mostra só "Investimento" e as caixas abrem mas não caem no jogo (ficam pendentes).

### Card 7: Dados de exemplo
**Vem marcado por padrão.** Popula o site com **jogadores, compras, avaliações e anúncios fictícios** pra ele não nascer vazio (assim você vê como fica "vivo" e o cliente não estranha um site sem nada). Tudo marcado como demo. **Antes de abrir pro público de verdade, remova** com `php cli/seed-demo.php --clean` (ou apagando no painel). Desmarque o checkbox se quiser instalar já limpo.

### Clique em **INSTALAR**

Se tudo deu certo, você vê uma tela verde dizendo:

> ✅ **Instalado com sucesso!**

E o `install.php` **se auto-renomeia** pra um arquivo com timestamp (segurança).

---

## 🧪 Passo 4 - Testar se funcionou

1. Acesse `https://seudominio.com.br/`: você deve ver a landing apocalipse
2. Acesse `https://seudominio.com.br/admin/login`: faça login com o usuário e senha do passo 3
3. No painel admin você vê:
   - Dashboard com stats - **com dados de exemplo** se você deixou o Card 7 marcado (jogadores/compras fictícios), ou **zerados** se instalou limpo
   - Lista de pacotes (6 seedados)
   - Configurações

🎉 **Se chegou aqui, o site está no ar!**

> 🧹 **Instalou com dados de exemplo?** Antes de divulgar pro público, limpe os fictícios com `php cli/seed-demo.php --clean` (ou apague no painel). Eles existem só pra você ver o site preenchido durante a configuração.

---

## 🎨 Passo 5 - Customizar (mínimo necessário antes de divulgar)

### 5.1 - Configurar redes sociais

`Admin → Configurações → Redes Sociais`

Cole os links que tiver:
- Discord (link de convite)
- YouTube, Instagram, Facebook, WhatsApp (opcional)

Os ícones aparecem automaticamente no rodapé. Deixe vazio pra esconder.

### 5.2 - Logo, favicon, backgrounds e cores (tudo pelo painel)

`Admin → Personalização Visual` (`/admin/customize`). **Não precisa mais de FTP nem editar arquivo:**
- **Logo, logo pequeno, favicon**: botão "Enviar" em cada um. PNG transparente (~250×250 pro logo principal).
- **Backgrounds** (hero, login, loja, 404, páginas) - botão "Enviar". Mínimo 1920×1080; **otimize antes** no [TinyPNG](https://tinypng.com) ou [Squoosh](https://squoosh.app) (de 2MB pra ~300KB sem perda visual).
- **Cores do site**: 10 cores. Dá pra escolher no quadradinho **ou digitar o código HEX** da sua marca (ex: `#e01b1b`); "Salvar cores" aplica na hora, no site e no painel.

> Tudo que você envia/edita aqui fica isolado (`assets/img/custom/` + `theme.override.css`) e **NÃO é perdido quando você atualizar o template**. Botão "Voltar ao padrão" desfaz qualquer item.

### 5.3 - Configurar IP/porta do servidor DayZ

`Admin → Configurações → Servidor DayZ`
- IP público
- Porta (geralmente 2302)

### 5.4 - Editar páginas legais

`Admin → Páginas`

Os arquivos `terms`, `privacy`, `refund` já foram seedados em PT-BR e EN-US. **Leia e adapte ao seu caso real.** Recomendamos revisão por advogado antes de divulgar pro público.

---

## 💳 Passo 6 - Configurar Mercado Pago (pra começar a vender)

### Se você não fez no install

1. Crie conta em https://www.mercadopago.com.br/
2. Acesse o painel de desenvolvedores: https://www.mercadopago.com.br/developers/panel
3. Crie uma aplicação
4. Pegue o **Access Token** e a **Public Key** (use os de produção `APP_USR-...` quando estiver pronto pra vender de verdade)
5. **Cole no painel:** `Admin → Configurações → 💳 Mercado Pago`. Não precisa de FTP nem editar arquivo.

> 🔒 **Por que essa parte pede sua senha de novo:** esses campos decidem **para qual conta o
> dinheiro vai**. Por isso só o `super_admin` mexe, o site confirma sua senha, testa o token
> no Mercado Pago antes de salvar, registra quem trocou e avisa no seu Discord de vendas.
> O valor salvo nunca mais aparece na tela: pra trocar, você digita o novo inteiro.
>
> 💡 Você pode trocar de conta quando quiser (mudou de titular, abriu MEI, rotacionou a
> chave) **sem depender de suporte**. Se preferir fixar no arquivo, o `config/config.php`
> continua tendo prioridade sobre o painel.

### Configurar o webhook

No painel MP, configure o webhook pra:
- URL: `https://seudominio.com.br/api/mp-webhook.php`
- Eventos: **Payments** (pagamentos)

Isso faz o site receber notificação quando o pagamento confirma, e creditar as moedas automaticamente.

### Testar

1. Vai no `/shop`
2. Escolhe um pacote, informa um SteamID válido (17 dígitos começando com 7656119)
3. Clica em COMPRAR - você é redirecionado pro Mercado Pago
4. Faz um pagamento PIX (modo TEST não cobra de verdade)
5. Volta pro site e confere em `Admin → Compras` que o status mudou pra `approved`
6. Confere em `Admin → Jogadores` que o saldo foi creditado

---

## 🎮 Passo 7 - Integrar com o Tecplay Agent

> Este passo só é necessário se você tem o `tecplay-agent.exe` instalado no servidor DayZ.

1. No servidor DayZ (via RDP):
   - Roda o `Install.bat` do agent (entregue separadamente pela Tecplay)
   - Cola o **AGENT_TOKEN** que você anotou no Passo 3 (Card 4)
   - URL da API: `https://seudominio.com.br/api/sync-players.php`
2. O agent começa a sincronizar moedas a cada 15 segundos

📞 **Sem o agent ainda?** Adquira em contato com a Tecplay.

---

## 🎮 Passo 7B - Entrega in-game NATIVA pelo mod Sparda (grátis, sem o Agent)

Se o seu servidor usa o **mod Sparda** (com WebsiteAPI), dá pra entregar as moedas **direto pelo mod**: sem precisar do `tecplay-agent.exe` pago nem do Bot. O site vende e credita o saldo; o mod **lê e grava** esse saldo direto na API do site.

### Como ligar (2 minutos)

1. **Abra** no painel: **Admin → 🎮 Integração Sparda**.
2. A página já mostra **2 URLs prontas**: com o seu `agent_token` **já embutido** e terminando em `&steamid=`:
   - **Api_Get** (ou **GetAPI**, conforme a versão): o mod **lê** o saldo do jogador.
   - **Api_Post** (ou **PostAPI**): o mod **grava** o saldo depois que o jogador gasta in-game.
   > Você **não copia o token separado**: ele já vem dentro das URLs. **Não remova o final `&steamid=`** (o mod cola o SteamID do jogador ali sozinho).
3. **Copie** o bloco pronto de 5 linhas. No `Config.json` do Sparda Store, **apague** a linha `EnableWebsiteAPI` e as linhas de API que já existem (`Api_Get`/`Api_Post` ou `GetAPI`/`PostAPI`) e cole o bloco no lugar. O `1` de `EnableWebsiteAPI` vai sem aspas. **Reinicie o servidor**: o mod só lê a config quando sobe.
   > **Por que os dois nomes?** O Sparda de agosto lê `Api_Get`/`Api_Post`; versões mais novas podem usar `GetAPI`/`PostAPI`. O mod ignora o nome que não conhece, então o bloco funciona nas duas. Em servidor **Linux**, o caminho também conta maiúscula: tem que ser `ModsSparda/Store/Config.json`.
4. **Pronto.** Compre uma moeda no site e veja o saldo aparecer in-game. A própria página mostra as **"Últimas movimentações via Sparda"** pra você confirmar que está conversando.

> ⚠️ Se a página avisar que o `agent_token` ainda está no **valor padrão**, troque por um token forte no `config/config.php` (os endpoints devolvem **401** até lá). Numa instalação normal o wizard já gerou um token forte - então geralmente já está pronto.

### "Já tenho o site rodando e vou atualizar - perco meu token / minha config?"

**Não.** O `agent_token` mora no `config/config.php`, e **atualizar nunca encosta nesse arquivo**: o `php cli/migrate.php` só mexe no **banco**, e só adiciona o que falta (nunca apaga seus dados: moedas, jogadores, compras, páginas e pacotes ficam intactos). Depois de atualizar, é só abrir **Admin → 🎮 Integração Sparda** e copiar as URLs - elas já saem com o **seu token de sempre**. Nada é resetado, nem suas moedas, jogadores, páginas ou cores.

---

## 🔐 Passo 8 - HTTPS e segurança final

### Habilitar HTTPS

Quase toda hospedagem moderna tem **Let's Encrypt grátis** no cPanel:
1. cPanel → SSL/TLS → **AutoSSL** ou **Let's Encrypt**
2. Selecione seu domínio e ative
3. Aguarde 10-30 minutos pra propagar

### Forçar redirect HTTP → HTTPS

No arquivo `.htaccess` da sua pasta pública, descomente estas 2 linhas (tire o `#` da frente):

```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### Conferir checklist de segurança

- [ ] `install.php` foi removido ou auto-renomeado
- [ ] o `update.php` **pode ficar** no servidor: ele exige login de `super_admin` e é como
      você vai atualizar o site nas próximas versões
- [ ] Admin com senha forte (12+ caracteres)
- [ ] AGENT_TOKEN com 32+ caracteres (o wizard gera assim)
- [ ] HTTPS ativo
- [ ] Webhook MP com `webhook_secret` configurado (opcional mas recomendado)

---

## 🆘 Algo deu errado?

### "Internal Server Error" ao acessar
- Geralmente é PHP < 8.0 ou `.htaccess` não suportado
- Confirme com a hospedagem que tem PHP 8.0+ e `mod_rewrite`

### "Banco indisponivel."
- Credenciais erradas no `config.php`
- Confirma `host`, `name`, `user`, `pass` contra o que cPanel mostra

### Páginas dão 404
- O `.htaccess` não está sendo lido (servidor sem `mod_rewrite`)
- Pede pra hospedagem habilitar `mod_rewrite` e `AllowOverride All`

### `install.php` diz que "esse banco JÁ TEM dados"
- É proteção, não defeito: o instalador se recusa a rodar num banco com dados pra não apagar
  nada. Use uma database **vazia**.
- Se o que você quer é **atualizar** um site que já existe, não use o `install.php`:
  suba os arquivos novos e rode `php cli/migrate.php` (veja o `ATUALIZAR.md`).

### Login admin não funciona após install
- Confere se o cookie de sessão está sendo aceito (HTTPS bloqueia cookies `Secure` em HTTP)
- Tenta acessar via aba anônima

---

## 📞 Suporte

**Lembrete da seção inicial:** suporte oficial Tecplay é exclusivo para versões **NÃO MODIFICADAS** com plano contratado.

### Planos de suporte (versão original)
👉 **https://tecplay.inf.br/suporte/**

Inclui:
- Diagnóstico e correção de problemas no template original
- Atualizações regulares (correções, melhorias, novas features)
- Direito de abrir ticket sugerindo novas funcionalidades

### Modificações sob demanda (algo específico só pra você)
👉 **https://tecplay.inf.br/servicos/#web**

Inclui:
- Customizações fora do template padrão
- Integrações específicas (Discord bot, mods, sistemas próprios)
- Desenvolvimento de features sob medida

### Canais

- 📧 **E-mail:** suporte@tecplay.inf.br
- 🌐 **Site:** https://tecplay.inf.br

> ⚠️ Pedidos de suporte para versões modificadas pelo cliente serão automaticamente direcionados ao serviço de modificação sob demanda. Não há como diagnosticar/atualizar código alterado por terceiros.

---

## 📚 Próximos passos (recomendados após estar no ar)

1. **Personaliza pacotes** (Admin → Pacotes → Editar) com seus preços
2. **Cria página "Sobre"** ou "Como Comprar" (Admin → Páginas → Nova)
3. **Configura backups automáticos** no cPanel da hospedagem
4. **Monitora vendas** em Admin → Dashboard
5. **Faz teste de compra real** com R$ 5 antes de divulgar pro público
6. **Quando estiver tudo OK,** divulga seu site!

🎯 **Bom servidor pra você, e boas vendas!**
