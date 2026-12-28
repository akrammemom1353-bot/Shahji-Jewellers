<?php
require_once __DIR__ . '/../includes/cart_service.php';
json_response(['count' => cart_total_count()]);
