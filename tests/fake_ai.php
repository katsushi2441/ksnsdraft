<?php
/** 試験用の AI。決まった下書きを返す。渡された文は fake_ai.log に残す（渡してはいけないものが混ざらないかを見るため）。 */
$j = json_decode((string)file_get_contents('php://input'), true); $u = (string)(end($j['messages'])['content'] ?? ''); if ($f = getenv('KS_FAKE_LOG')) file_put_contents($f, $u, FILE_APPEND); header('Content-Type: application/json');
echo json_encode(array('choices' => array(array('message' => array('content' => json_encode(array('body' => "試験の下書きです。\n道具の名前を、ひとつずつ覚えます。", 'photo' => '名札の付いた棚', 'tags' => array('#工具', '新人')), JSON_UNESCAPED_UNICODE))))), JSON_UNESCAPED_UNICODE);
