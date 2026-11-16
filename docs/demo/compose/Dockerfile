# Everything Carp offline demo: WordPress files baked into the image (fast on Windows, no slow bind mounts).
# Served from /var/www/ec (not /var/www/html, which the base image marks as a volume and would go stale).
FROM wordpress:php8.3-apache
COPY site/ /var/www/ec/
RUN chown -R www-data:www-data /var/www/ec \
 && sed -ri 's#/var/www/html#/var/www/ec#g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
 && { echo 'memory_limit=512M'; echo 'max_execution_time=120'; echo 'upload_max_filesize=64M'; } > /usr/local/etc/php/conf.d/demo.ini
WORKDIR /var/www/ec
