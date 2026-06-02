<?php

/**
 * Core dispatcher for building chatbot database context (OpenCart).
 * Helper utilities now live in dedicated files under helpers/.
 */

require_once __DIR__ . '/helpers/text_helpers.php';
require_once __DIR__ . '/helpers/intent_helpers.php';
require_once __DIR__ . '/helpers/context_helpers.php';

// Build a database query context based on extracted keywords.
function buildDatabaseContext($db, $message)
{
    $language = itxchatbot_detect_language($message);
    $languageId = itxchatbot_get_default_language_id($db);
    $labels = function_exists('itxchatbot_context_labels') ? itxchatbot_context_labels($language) : [];
    $modelLabel = $labels['model'] ?? 'Model';
    $priceLabel = $labels['price'] ?? 'Price';
    $lineHasProductInfo = static function (string $line) use ($modelLabel, $priceLabel): bool {
        $targets = [];
        foreach ([$modelLabel, $priceLabel, 'Model', 'Price'] as $label) {
            if ($label === '') {
                continue;
            }
            $targets[] = $label . ':';
        }
        foreach ($targets as $needle) {
            if ($needle !== '' && stripos($line, $needle) !== false) {
                return true;
            }
        }
        return false;
    };

    if (itxchatbot_is_greeting($message)) {
        return [
            'entries' => [itxchatbot_language_instruction($language, 'greeting')],
            'has_context' => true,
            'language' => $language,
        ];
    }

    if (!itxchatbot_is_valid_db($db)) {
        return [
            'entries' => [],
            'has_context' => false,
            'language' => $language,
        ];
    }

    $context = [itxchatbot_language_instruction($language)];
    itxchatbot_refresh_exchange_rate($db);
    $intent = itxchatbot_detect_intent($message);
    $isProductRelated = itxchatbot_is_product_related($message);
    $detailKeywords = function_exists('itxchatbot_extract_detail_keywords')
        ? itxchatbot_extract_detail_keywords($message)
        : [];
    $hasDetailKeywords = !empty($detailKeywords);

    $buildResult = static function (array $entries, bool $hasContext) use ($language): array {
        return [
            'entries' => $entries,
            'has_context' => $hasContext,
            'language' => $language,
        ];
    };

    if ($intent === 'contact') {
        $contact = itxchatbot_build_contact_context($db, $language, $languageId);
        return $buildResult(array_merge($context, $contact), !empty($contact));
    }

    if ($intent === 'category_group') {
        $group = itxchatbot_build_category_group_context($db, $language, $languageId);
        return $buildResult(array_merge($context, $group), !empty($group));
    }

    if ($intent === 'new_products') {
        $newProducts = itxchatbot_build_new_products_context($db, $language, $languageId);
        $newProducts = is_array($newProducts) ? $newProducts : [];
        return $buildResult(array_merge($context, $newProducts), !empty($newProducts));
    }

    if ($intent === 'promotion') {
        $promotion = itxchatbot_build_promotion_context($db, $language, $languageId);
        return $buildResult(array_merge($context, $promotion), !empty($promotion));
    }

    if ($intent === 'compare') {
        $comparison = itxchatbot_build_comparison_context($db, $message, $language, $languageId);
        return $buildResult(array_merge($context, $comparison), !empty($comparison));
    }

    $filters = itxchatbot_extract_request_filters($db, $message, $languageId);

    if ($intent === 'general' && !$isProductRelated && !$hasDetailKeywords) {
        return $buildResult($context, false);
    }

    if ($intent === 'availability') {
        $availability = itxchatbot_build_availability_context($db, $message, $language, $languageId);
        return $buildResult(array_merge($context, $availability), !empty($availability));
    }

    if ($intent === 'detail') {
        $detail = itxchatbot_build_detail_context($db, $message, $language, $languageId);
        return $buildResult(array_merge($context, $detail), !empty($detail));
    }

    if ($intent === 'inventory_overview') {
        $inventory = itxchatbot_build_inventory_overview_context($db, $language, $languageId, 20);
        $inventory = is_array($inventory) ? $inventory : [];
        return $buildResult(array_merge($context, $inventory), !empty($inventory));
    }

    if ($intent === 'list') {
        $list = itxchatbot_build_list_context($db, $filters, $language, $languageId);
        return $buildResult(array_merge($context, $list), !empty($list));
    }

    $hasListFilters = (
        (!empty($filters['brand']))
        || (!empty($filters['category']))
        || (!empty($filters['manufacturer_ids']))
        || (!empty($filters['category_ids']))
    );

    if (
        $intent !== 'list'
        && $filters['budget'] === null
        && $isProductRelated
        && $hasListFilters
    ) {
        $list = itxchatbot_build_list_context($db, $filters, $language, $languageId);
        if (!empty($list)) {
            return $buildResult(array_merge($context, $list), !empty($list));
        }
    }

    if ($filters['budget'] !== null) {
        $budget = itxchatbot_build_budget_context($db, $filters, $language, $languageId);
        return $buildResult(array_merge($context, $budget), !empty($budget));
    }

    $dataAdded = false;
    $keywordContext = itxchatbot_build_keyword_detail_context($db, $message, $language, $languageId);
    $keywordHasProductLines = false;

    if (!empty($keywordContext)) {
        foreach ($keywordContext as $line) {
            if ($lineHasProductInfo($line)) {
                $keywordHasProductLines = true;
                break;
            }
        }

        $context = array_merge($context, $keywordContext);
        $dataAdded = true;
    }

    if ($dataAdded && !$keywordHasProductLines) {
        $context = array_merge($context, itxchatbot_build_store_snapshot_context($db, $language, $languageId));
    }

    $hasProductInfo = false;
    foreach ($context as $line) {
        if ($lineHasProductInfo($line)) {
            $hasProductInfo = true;
            break;
        }
    }

    $hasContext = $dataAdded && $hasProductInfo;


    return $buildResult($context, $hasContext);
}
