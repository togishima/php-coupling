FROM php:8.4-cli-alpine

LABEL org.opencontainers.image.source="https://github.com/togishima/php-coupling"
LABEL org.opencontainers.image.description="PHP Coupling Analyzer - Visualize design quality by analyzing coupling strength and distance"
LABEL org.opencontainers.image.licenses="MIT"



# Copy the PHAR file
COPY php-coupling.phar /usr/local/bin/php-coupling
RUN chmod +x /usr/local/bin/php-coupling

# Set working directory for volume mount
WORKDIR /app

ENTRYPOINT ["php", "/usr/local/bin/php-coupling"]
CMD ["--help"]
