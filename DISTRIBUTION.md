# EchoPay Module Distribution Guide

This document outlines how to package, distribute, and maintain the EchoPay Magento 2 payment module across different distribution channels.

## Table of Contents

1. [Version Management](#version-management)
2. [Distribution Methods](#distribution-methods)
3. [Installation Management](#installation-management)
4. [Release Process](#release-process)
5. [Quality Assurance](#quality-assurance)

## Version Management

### Semantic Versioning

Follow [Semantic Versioning](https://semver.org/) format: `MAJOR.MINOR.PATCH`

**Examples:**
- `1.0.0` - Initial release
- `1.1.0` - New features added (backward compatible)
- `1.0.1` - Bug fixes only
- `2.0.0` - Breaking changes

### Update Version in Multiple Places

When releasing a new version, update:

1. **composer.json**
   ```json
   "version": "1.0.1"
   ```

2. **etc/module.xml**
   ```xml
   <module name="Echopay_Payment" setup_version="1.0.1"/>
   ```

3. **README.md** (Changelog section)

4. **Git tag**
   ```bash
   git tag -a v1.0.1 -m "Version 1.0.1: Bug fixes"
   git push origin v1.0.1
   ```

## Distribution Methods

### 1. Via Composer (Packagist) - RECOMMENDED

**Best for**: Full-featured, versioned distribution

**Setup:**
```bash
# 1. Create GitHub repository
git clone <your-repo>
cd echopay-module-payment

# 2. Register on packagist.org
# Visit https://packagist.org/submit

# 3. Enter GitHub URL:
# https://github.com/echopay/magento2-module-payment

# 4. Connect GitHub to auto-update on push
# (Packagist detects git tags)

# 5. Tag release
git tag v1.0.0
git push origin v1.0.0
```

**Users install via:**
```bash
composer require echopay/module-payment:^1.0
```

**Advantages:**
- Automatic updates on tag push
- Version constraints support
- Dependency management
- Standard Magento distribution

**Disadvantages:**
- Requires GitHub public repo (or private Packagist)
- Takes time to index on Packagist

---

### 2. Via Magento Marketplace

**Best for**: Official Magento marketplace distribution

**Requirements:**
- Magento Marketplace account
- Security Scan Tool clearance
- Code review approval
- Support contact info

**Setup Steps:**

1. Create Marketplace account at https://marketplace.magento.com
2. Complete seller profile
3. Submit extension with:
   - `composer.json` properly configured
   - `registration.php` present
   - `etc/module.xml` setup
   - README with features, requirements, support
   - Screenshots/demo video
   - Privacy policy and support URL

4. Marketplace reviews submission
5. Upon approval, it's listed publicly

**Advantages:**
- Official Magento endorsement
- Built-in marketplace search and discovery
- Revenue sharing (if applicable)
- Professional credibility

**Disadvantages:**
- Review process takes time (1-2 weeks)
- Strict code quality requirements
- Marketplace fees (typically 25%)
- Review on each update

---

### 3. Direct Distribution (ZIP/TAR)

**Best for**: Enterprise customers, SaaS platforms

**Package Creation:**
```bash
# Create clean package without git/dev files
tar --exclude='.git' \
    --exclude='.github' \
    --exclude='node_modules' \
    --exclude='.DS_Store' \
    -czf echopay-module-payment-1.0.0.tar.gz \
    app/code/Echopay/Payment/

# Or ZIP format
zip -r echopay-module-payment-1.0.0.zip \
    app/code/Echopay/Payment/ \
    -x "*.git*" "node_modules/*" ".DS_Store"
```

**Distribution:**
- Provide download link on website
- Email to customers
- Share via file hosting (AWS S3, etc)

**Installation:**
```bash
# Customer downloads and extracts
tar xzf echopay-module-payment-1.0.0.tar.gz -C /path/to/magento/

# Run setup
php bin/magento setup:upgrade
```

**Advantages:**
- Full control over distribution
- Can distribute to specific customers
- No marketplace fees
- No review delays

**Disadvantages:**
- Manual version management
- No automatic updates
- Must handle download links
- Customer support on you

---

### 4. Private Composer Repository

**Best for**: Enterprise/SaaS with custom deployment

**Setup with Satis (self-hosted):**

```bash
# 1. Create satis config
{
  "name": "EchoPay Private Packages",
  "homepage": "https://packages.echopay.com",
  "repositories": [
    {"type": "git", "url": "git@github.com:echopay/magento2-module-payment.git"}
  ],
  "require-all": true
}

# 2. Build repository
php bin/satis build satis.json web/

# 3. Host on web server
# https://packages.echopay.com
```

**Users configure Composer:**
```json
{
  "repositories": [
    {
      "type": "composer",
      "url": "https://packages.echopay.com"
    }
  ],
  "require": {
    "echopay/module-payment": "^1.0"
  }
}
```

**Advantages:**
- Full version control
- Private distribution
- Enterprise-grade
- Automatic updates via tags

**Disadvantages:**
- Infrastructure cost
- Maintenance overhead
- Requires server setup

---

## Installation Management

### Enable/Disable Commands

**Enable (installed but disabled):**
```bash
php bin/magento module:enable Echopay_Payment
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

**Disable (keep files, disable execution):**
```bash
php bin/magento module:disable Echopay_Payment
php bin/magento setup:upgrade
```

**Check Status:**
```bash
php bin/magento module:status | grep Echopay
# Output: Echopay_Payment (enabled/disabled)
```

### Uninstall/Remove

**Via Composer:**
```bash
composer remove echopay/module-payment
php bin/magento setup:upgrade
php bin/magento cache:flush
```

**Manual Cleanup:**
```bash
# Remove module files
rm -rf app/code/Echopay/Payment

# Remove database tables/data (if any)
mysql -u root magento_db < remove_echopay_tables.sql

# Run setup
php bin/magento setup:upgrade
php bin/magento cache:clean
```

---

## Release Process

### Pre-Release Checklist

- [ ] Code review completed
- [ ] All tests passing
- [ ] Security scan clear
- [ ] Documentation updated
- [ ] Version number updated (composer.json, module.xml)
- [ ] Changelog entry added
- [ ] Performance tested

### Release Steps

1. **Create Release Branch:**
   ```bash
   git checkout -b release/v1.0.1
   ```

2. **Update Versions:**
   ```bash
   # Update composer.json
   vim composer.json  # version: "1.0.1"
   
   # Update module.xml
   vim etc/module.xml  # setup_version="1.0.1"
   
   # Update README.md changelog
   ```

3. **Commit and Tag:**
   ```bash
   git add -A
   git commit -m "Release v1.0.1"
   git tag -a v1.0.1 -m "Version 1.0.1: Bug fixes and improvements"
   git push origin release/v1.0.1
   git push origin v1.0.1
   ```

4. **Merge to Main:**
   ```bash
   git checkout main
   git merge release/v1.0.1
   git push origin main
   ```

5. **Create GitHub Release:**
   - Go to GitHub Releases page
   - Click "Draft a new release"
   - Select tag v1.0.1
   - Title: "Version 1.0.1"
   - Description: Changelog and release notes
   - Attach packaged file (optional)
   - Publish

6. **Verify Packagist:**
   - Log into packagist.org
   - Check that v1.0.1 appears
   - Can take 5-15 minutes to auto-update

### Automated Release (GitHub Actions)

Create `.github/workflows/release.yml`:

```yaml
name: Release on Tag

on:
  push:
    tags:
      - 'v*'

jobs:
  release:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      
      - name: Create Release Package
        run: |
          tar -czf echopay-module-payment-${GITHUB_REF#refs/tags/v}.tar.gz \
            app/code/Echopay/Payment/
      
      - name: Create GitHub Release
        uses: softprops/action-gh-release@v1
        with:
          files: echopay-module-payment-*.tar.gz
        env:
          GITHUB_TOKEN: ${{ secrets.GITHUB_TOKEN }}
      
      - name: Notify on Slack
        run: |
          curl -X POST ${{ secrets.SLACK_WEBHOOK }} \
            -d "text=EchoPay Module ${{ github.ref }} released"
```

---

## Quality Assurance

### Testing Before Release

```bash
# PHP Lint
php -l app/code/Echopay/Payment/*/*.php

# PHPCodeSniffer (Magento standards)
./vendor/bin/phpcs --standard=Magento2 app/code/Echopay/

# PHPStan (static analysis)
./vendor/bin/phpstan analyse app/code/Echopay/

# Unit Tests
./vendor/bin/phpunit app/code/Echopay/Payment/Test/Unit/

# Integration Tests
php bin/magento dev:tests:run integration app/code/Echopay/
```

### Compatibility Matrix

Test against:
- **Magento**: 2.3.x, 2.4.0, 2.4.1, 2.4.2, 2.4.3
- **PHP**: 7.4, 8.0, 8.1
- **MySQL**: 5.7, 8.0

### Security Considerations

- No hardcoded credentials
- Validate all inputs
- Sanitize outputs
- Use Magento encryption for sensitive data
- Follow Magento security guidelines

---

## Support & Maintenance

### Versioning Policy

- **1.x**: Magento 2.3, 2.4 support
- **2.x**: Future major versions (if needed)
- **EOL**: Announce 6 months before ending support

### Bug Fixes

- Patch releases (1.0.x) for bug fixes
- Maintain last 2 minor versions with fixes

### Feature Requests

- Plan in ROADMAP.md
- Include in minor version releases

### Communication

- Document breaking changes in CHANGELOG
- Email customers about major updates
- Publish release notes

---

## Summary

| Method | Complexity | Distribution | Updates | Cost |
|--------|-----------|--------------|---------|------|
| **Composer** | Low | Automatic | Yes | Free |
| **Marketplace** | Medium | Official | Indexed | 25% fee |
| **Direct** | Low-Medium | Manual | No | Variable |
| **Private** | High | Automatic | Yes | Infra cost |

**Recommended**: Start with **Composer (Packagist)** + **Direct Distribution**, upgrade to **Marketplace** as you gain users.
