#!/bin/bash
# EchoPay Module Management Commands Quick Reference
# Use these commands for managing the EchoPay payment module

# =============================================================================
# INSTALLATION
# =============================================================================

# Install via Composer (recommended)
composer require echopay/module-payment

# Install from ZIP/TAR (manual)
tar -xzf echopay-module-payment-1.0.0.tar.gz -C /path/to/magento/
cd /path/to/magento

# After installation, always run:
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:flush

# =============================================================================
# ENABLE / DISABLE
# =============================================================================

# Enable module
php bin/magento module:enable Echopay_Payment

# Disable module
php bin/magento module:disable Echopay_Payment

# Check if module is enabled/disabled
php bin/magento module:status Echopay_Payment

# List all modules status
php bin/magento module:status | grep Echopay

# =============================================================================
# TROUBLESHOOTING
# =============================================================================

# Clear all caches
php bin/magento cache:flush

# Clear specific cache types
php bin/magento cache:clean config
php bin/magento cache:clean full_page
php bin/magento cache:clean layout

# Disable cache during development
php bin/magento cache:disable

# Enable cache for production
php bin/magento cache:enable

# =============================================================================
# UPDATES & UPGRADES
# =============================================================================

# Update via Composer
composer update echopay/module-payment

# Check for module updates
composer outdated echopay/module-payment

# Show module version
composer show echopay/module-payment

# After update, run:
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy

# =============================================================================
# UNINSTALL / REMOVE
# =============================================================================

# Remove via Composer (recommended)
composer remove echopay/module-payment

# After removal:
php bin/magento setup:upgrade
php bin/magento cache:flush

# Manual removal (if not via Composer)
rm -rf app/code/Echopay/Payment

# Then run setup
php bin/magento setup:upgrade

# =============================================================================
# DATABASE
# =============================================================================

# Backup database before major changes
mysqldump -u username -p database_name > backup_$(date +%Y%m%d).sql

# View database tables created by Echopay
mysql -u username -p -e "SHOW TABLES LIKE '%echopay%';" database_name

# =============================================================================
# DEBUGGING
# =============================================================================

# Enable developer mode (if needed)
php bin/magento deploy:mode:set developer

# Set to production mode
php bin/magento deploy:mode:set production

# Recompile (for development mode changes)
php bin/magento setup:di:compile

# Regenerate static content
php bin/magento setup:static-content:deploy

# Check for errors in log
tail -50 var/log/system.log
tail -50 var/log/exception.log

# =============================================================================
# CONFIGURATION
# =============================================================================

# Access payment configuration in admin:
# Stores → Configuration → Sales → Payment Methods → EchoPay

# Export configuration
php bin/magento config:show sales/payment

# Export EchoPay config specifically
php bin/magento config:show | grep echopay

# =============================================================================
# TESTING
# =============================================================================

# Test module installation
php bin/magento module:status Echopay_Payment

# Verify payment method appears
# (Check if "EchoPay" appears in checkout payment methods)

# Test admin configuration access
# (Navigate to: Stores → Configuration → Sales → Payment Methods)

# Check for JavaScript errors (admin)
# (Browser DevTools → Console tab - should see no red errors)

# =============================================================================
# USEFUL INFO
# =============================================================================

# Module location
ls -la app/code/Echopay/Payment/

# Check module configuration
cat app/code/Echopay/Payment/etc/module.xml

# View current version
grep '"version"' app/code/Echopay/Payment/composer.json

# =============================================================================
# HELPFUL FILES
# =============================================================================

# Documentation
cat magento/app/code/Echopay/Payment/README.md

# Distribution guide
cat DISTRIBUTION.md

# Module registration
cat app/code/Echopay/Payment/registration.php

# =============================================================================
# QUICK COMMAND SEQUENCES
# =============================================================================

# Fresh install
composer require echopay/module-payment && \
php bin/magento setup:upgrade && \
php bin/magento setup:di:compile && \
php bin/magento setup:static-content:deploy && \
php bin/magento cache:flush

# Quick update after changes
php bin/magento setup:upgrade && \
php bin/magento cache:flush

# Complete fresh deployment
php bin/magento setup:upgrade && \
php bin/magento setup:di:compile && \
php bin/magento setup:static-content:deploy && \
php bin/magento indexer:reindex && \
php bin/magento cache:flush

# Verify everything working
php bin/magento module:status && \
php bin/magento cache:status && \
tail -20 var/log/system.log
