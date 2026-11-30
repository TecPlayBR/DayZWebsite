-- Streamers: entidade PROPRIA (codigo separado do cupom de desconto).
-- O "Apoie seu Streamer" valida contra streamers.code - um streamer PODE ter um
-- cupom de desconto vinculado (coupon_code), mas o codigo de apoio e distinto.
CREATE TABLE IF NOT EXISTS streamers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(40) NOT NULL UNIQUE,   -- codigo do streamer (apoiar)
    name            VARCHAR(80) NOT NULL,
    bio             TEXT NULL,
    avatar_url      VARCHAR(300) NULL,
    photos_json     TEXT NULL,                     -- ["/assets/img/streamers/x.webp", ...]
    channel_url     VARCHAR(300) NULL,             -- canal principal (twitch/youtube)
    video_urls_json TEXT NULL,                     -- ["https://youtu.be/...", ...]
    coupon_code     VARCHAR(40) NULL,              -- cupom de desconto vinculado (opcional, distinto)
    featured        TINYINT(1) NOT NULL DEFAULT 0, -- destaque na home
    active          TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      INT NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sem streamer pre-cadastrado: cada site cadastra os seus em /admin/streamers.
-- Antes esta migration semeava, em TODO site novo, o streamer parceiro de um servidor so,
-- com foto e o selo "Streamer Oficial" na home. Site ja instalado nao muda (a migration so
-- roda uma vez), o dono confere em /admin/streamers.
