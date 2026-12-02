<?php

return [
  /*
  |===============================================
  | bitdefender — SSL certificate patterns
  |===============================================
  |
  | Client uploads System keychain subject/issuer (+ 24h validity).
  | Server sets ssl_certificate_valid when any uploaded cert is valid
  | for 24h and subject/issuer contains one of these substrings
  | (case-insensitive).
  |
  | Sources (merged, unique):
  | 1) BITDEFENDER_SSL_CERT_PATTERNS / ssl_cert_patterns (comma-separated)
  | 2) YAML at ssl_cert_patterns_path when the file exists
  |    (top-level list, or a `patterns:` list)
  |
  | Defaults cover Bitdefender / EP Security vendor certs. Add org
  | SSL-inspection CAs via .env and/or local/module_configs YAML.
  |
  */

  'ssl_cert_patterns' => env('BITDEFENDER_SSL_CERT_PATTERNS', 'bitdefender,epsecurity'),

  'ssl_cert_patterns_path' => env(
      'BITDEFENDER_SSL_CERT_PATTERNS_PATH',
      module_conf('bitdefender_ssl_cert_patterns.yml')
  ),
];
