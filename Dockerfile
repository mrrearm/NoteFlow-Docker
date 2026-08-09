FROM php:8.2-cli-alpine

# Estensioni necessarie: pdo_sqlite (database), zip (backup/import ZIP),
# mbstring (gestione corretta di testo Unicode/CJK, es. mb_substr)
RUN apk add --no-cache libzip-dev sqlite-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_sqlite zip mbstring

WORKDIR /var/www/html

# Copia solo l'applicazione web (vedi .dockerignore per le esclusioni)
COPY . .

# Il database vive FUORI dalla cartella pubblica servita da PHP, per
# evitare che il file .sqlite sia scaricabile direttamente via browser.
# Il volume Docker viene montato qui (vedi docker-compose.yml).
RUN mkdir -p /data \
    && chown -R www-data:www-data /data /var/www/html

ENV NOTEFLOW_DB_PATH=/data/noteflow.sqlite

# NOTA: non passiamo a un utente limitato (es. www-data) perché su bind
# mount da host (comune su Raspberry Pi/CasaOS) gli ID utente tra host e
# container spesso non combaciano, causando errori di scrittura sul
# database ("unable to open database file"). Il container resta comunque
# isolato dal resto del sistema grazie a Docker: per un uso domestico
# single-user come questo, girare come root dentro il container è una
# semplificazione sicura e pragmatica.

EXPOSE 8080

# Il server di sviluppo integrato in PHP è più che sufficiente per un
# uso casalingo su NAS/CasaOS (un solo processo, traffico ridotto).
CMD ["php", "-S", "0.0.0.0:8080", "-t", "/var/www/html"]
