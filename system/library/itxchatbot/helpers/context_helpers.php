<?php

/**
 * Aggregates the split context helper modules to preserve the original API surface.
 */

require_once __DIR__ . '/context/context_db.php';
require_once __DIR__ . '/context/context_currency.php';
require_once __DIR__ . '/context/context_localization.php';
require_once __DIR__ . '/context/context_queries.php';
require_once __DIR__ . '/context/context_builders_catalog.php';
require_once __DIR__ . '/context/context_builders_store.php';
