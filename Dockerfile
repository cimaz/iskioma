# Ίσκιωμα — PHP 8.3 με Apache. Το pdo_sqlite υπάρχει ήδη στην επίσημη εικόνα.
FROM php:8.3-apache

# Ενεργοποίηση των .htaccess, ώστε να κλειδώνουν οι φάκελοι lib/ και data/.
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && mkdir -p /var/lib/iskioma \
 && chown www-data:www-data /var/lib/iskioma

# Η βάση SQLite ζει εκτός του δημόσιου φακέλου, σε μόνιμο volume.
ENV ISKIOMA_DB=/var/lib/iskioma/iskioma.sqlite
VOLUME /var/lib/iskioma
