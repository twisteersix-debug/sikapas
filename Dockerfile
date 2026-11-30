FROM php:8.2-cli

# Install PDO MySQL
RUN docker-php-ext-install pdo pdo_mysql

# Copy aplikasi
COPY . /var/www/html/

# Folder upload wajib ada; JANGAN 777 (dulu: siapa saja di server
# bisa tulis file). 755 cukup — PHP jalan sebagai pemilik folder.
RUN mkdir -p /var/www/html/uploads/dokumen /var/www/html/uploads/foto \
    && chmod -R 755 /var/www/html

WORKDIR /var/www/html

# Railway mengisi $PORT (default 8080 di bawah). EXPOSE disamakan.
EXPOSE 8080

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} router.php"]
