<?php

namespace App\Http\Requests\Admin;

/**
 * Same fields, rules and body sanitization as creation — kept as its own
 * class so the controller signature still documents which action it
 * validates.
 */
class UpdatePageRequest extends StorePageRequest {}
