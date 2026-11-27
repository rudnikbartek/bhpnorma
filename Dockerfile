# bhpnorma.pl: October CMS (build 443, Laravel 5.1) przeniesiony 1:1 z AZ.pl.
# PHP 7.1 (jak na starym hostingu) z gotowymi rozszerzeniami gd, zip, pdo_sqlite.
# Baza: SQLite na trwałym wolumenie, pliki z panelu (media/uploads) też na wolumenie.
FROM webdevops/php-apache:7.1

ENV WEB_DOCUMENT_ROOT=/app \
    PHP_DATE_TIMEZONE=Europe/Warsaw \
    PHP_MEMORY_LIMIT=256M \
    PHP_UPLOAD_MAX_FILESIZE=32M \
    PHP_POST_MAX_SIZE=32M \
    PHP_MAX_EXECUTION_TIME=120 \
    PHP_DISPLAY_ERRORS=0

# Za Coolify (Traefik) HTTPS kończy się na proxy: przekazujemy to do PHP.
COPY docker/apache-proxy.conf /opt/docker/etc/httpd/conf.d/20-proxy.conf
COPY docker/entrypoint.sh /opt/docker/provision/entrypoint.d/50-bhpnorma.sh
COPY --chown=application:application src/ /app/

# Zawartość startowa wolumenów (kopiowana przy pierwszym uruchomieniu).
RUN mkdir -p /opt/seed/db /app/storage/db \
 && cp -a /app/storage/app /opt/seed/app \
 && chmod +x /opt/docker/provision/entrypoint.d/50-bhpnorma.sh
COPY --chown=application:application docker/database.sqlite /opt/seed/db/database.sqlite

VOLUME ["/app/storage/app", "/app/storage/db"]
EXPOSE 80
