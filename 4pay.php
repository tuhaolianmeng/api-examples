<?php
/**
 * 商户支付对接示例
 * 签名规则：所有非空参数值的参数按照参数名ASCII码从小到大排序（字典序），
 * 使用URL键值对的格式拼接成明文字符串后，使用MD5加密生成签名串（32位大写）
 */

class PaymentOrder {
    private $apiUrl = '';
    private $apiKey = ''; // 商户API密钥

    /**
     * 设置API密钥
     * @param string $apiKey 商户API密钥
     */
    public function setApiKey($apiKey) {
        $this->apiKey = $apiKey;
    }

    /**
     * 设置API地址
     * @param string $apiUrl API地址
     */
    public function setApiUrl($apiUrl) {
        $this->apiUrl = $apiUrl;
    }

    /**
     * 生成签名
     * @param array $params 参数数组
     * @param string $apiKey 商户API密钥
     * @return string 签名字符串（32位大写）
     */
    public function generateSign($params, $apiKey) {
        // 1. 过滤空值参数
        $filteredParams = array_filter($params, function($value) {
            return $value !== null && $value !== '';
        });

        // 2. 按照参数名ASCII码从小到大排序（字典序）
        ksort($filteredParams);

        // 3. 拼接成URL键值对格式
        $signString = '';
        foreach ($filteredParams as $key => $value) {
            $signString .= $key . '=' . $value . '&';
        }

        // 4. 添加商户密钥
        $signString .= 'key=' . $apiKey;

        // 5. MD5加密并转大写
        $sign = strtoupper(md5($signString));

        return $sign;
    }

    /**
     * 创建支付订单
     * @param array $orderData 订单数据
     * @return array 响应结果
     */
    public function createOrder($orderData) {
        // 生成签名
        $sign = $this->generateSign($orderData, $this->apiKey);
        $orderData['sign'] = $sign;

        // 发送HTTP请求
        $response = $this->sendHttpRequest($this->apiUrl, $orderData);

        return $response;
    }

    /**
     * 发送HTTP请求（使用cURL）
     * @param string $url 请求URL
     * @param array $data 请求数据
     * @return array 响应结果
     */
    private function sendHttpRequest($url, $data) {
        // 检查cURL是否可用
        if (!function_exists('curl_init')) {
            return [
                'success' => false,
                'error' => 'cURL扩展未安装或未启用'
            ];
        }

        $ch = curl_init();

        // 设置cURL选项
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: PaymentOrder/1.0'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);

        // 执行请求
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);

        curl_close($ch);

        // 处理错误
        if ($error) {
            return [
                'success' => false,
                'error' => "cURL Error ($errno): $error",
                'http_code' => $httpCode
            ];
        }

        // 解析响应
        $result = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'JSON解析失败: ' . json_last_error_msg(),
                'http_code' => $httpCode,
                'raw_response' => $response
            ];
        }

        return [
            'success' => $httpCode === 200,
            'http_code' => $httpCode,
            'data' => $result
        ];
    }
}

// 添加HTML头部，设置字符编码和样式
echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>商户支付对接示例</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; }
        .section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background-color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { background-color: #d4edda; border-color: #c3e6cb; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; }
        .info { background-color: #d1ecf1; border-color: #bee5eb; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; border: 1px solid #e9ecef; }
        .url { word-break: break-all; color: #007bff; }
        .code-example { background-color: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff; }
        h1 { color: #333; text-align: center; }
        h2 { color: #495057; border-bottom: 2px solid #dee2e6; padding-bottom: 10px; }
        h3 { color: #6c757d; }
    </style>
</head>
<body>
<div class="container">
    <h1>商户支付对接示例</h1>';

// 使用示例
try {
    $payment = new PaymentOrder();

    // 商户配置 - 请修改这些参数
    $mchNo = 'M20250616428537';                    // 商户号
    $apiKey = 'test_api_key_for_merchant'; // 商户API密钥
    $apiUrl = 'https://tg.74444444.xyz/api/pay/order/'; // API地址

    // 设置配置
    $payment->setApiKey($apiKey);
    $payment->setApiUrl($apiUrl);

    // 订单数据
    $orderData = [
        'amount' => '20000',           // 金额（分）
        'clientIp' => '192.168.1.100', // 客户端IP
        'mchNo' => $mchNo,            // 商户号
        'mchOrderNo' => 'PHP_' . time(), // 商户订单号
        'notifyUrl' => 'https://your-domain.com/notify', // 异步通知地址
        'productId' => '5555',         // 产品ID
        'reqTime' => time() * 1000,    // 请求时间戳（毫秒）
        'subject' => '测试商品',        // 商品标题（可选）
        'body' => '测试商品描述',       // 商品描述（可选）
        'returnUrl' => 'https://your-domain.com/return', // 同步返回地址（可选）
        'userId' => 'user123',         // 用户ID（可选）
        'extParam' => 'extra_data'     // 扩展参数（可选）
    ];

    echo '<div class="section info">';
    echo '<h2>📋 请求信息</h2>';
    echo '<p><strong>请求URL:</strong> <span class="url">' . $apiUrl . '</span></p>';
    echo '<p><strong>商户号:</strong> ' . $mchNo . '</p>';
    echo '<p><strong>请求数据:</strong></p>';
    echo '<pre>' . json_encode($orderData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</pre>';
    echo '</div>';

    // 创建订单
    $result = $payment->createOrder($orderData);

    if ($result['success']) {
        echo '<div class="section success">';
        echo '<h2>✅ 下单成功！</h2>';
        echo '<p><strong>HTTP状态码:</strong> ' . $result['http_code'] . '</p>';
        echo '<p><strong>响应数据:</strong></p>';
        echo '<pre>' . json_encode($result['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</pre>';

        // 处理成功响应
        if (isset($result['data']['code']) && $result['data']['code'] === 0) {
            $payData = $result['data']['data'];
            echo '<h3>🎯 支付信息</h3>';
            echo '<p><strong>支付链接:</strong> <a href="' . $payData['payData'] . '" target="_blank" class="url">' . $payData['payData'] . '</a></p>';
            echo '<p><strong>平台订单号:</strong> ' . $payData['payOrderId'] . '</p>';
            echo '<p><strong>商户订单号:</strong> ' . $payData['mchOrderNo'] . '</p>';
            echo '<p><strong>订单金额:</strong> ' . $payData['amount'] . '分</p>';
        }
        echo '</div>';
    } else {
        echo '<div class="section error">';
        echo '<h2>❌ 下单失败！</h2>';
        echo '<p><strong>错误信息:</strong></p>';
        echo '<pre>' . json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</pre>';
        echo '</div>';
    }

} catch (Exception $e) {
    echo '<div class="section error">';
    echo '<h2>💥 异常</h2>';
    echo '<p>' . $e->getMessage() . '</p>';
    echo '</div>';
}

// 代码示例
echo '<div class="section info">';
echo '<h2>💻 代码示例</h2>';
echo '<div class="code-example">';
echo '<h3>PHP代码示例：</h3>';
echo '<pre><code>// 1. 创建支付对象
$payment = new PaymentOrder();

// 2. 设置商户配置
$payment->setApiKey("你的API密钥");
$payment->setApiUrl("http://api.domain.xyz/api/pay/order/");

// 3. 准备订单数据
$orderData = [
    "amount" => "20000",           // 金额（分）
    "clientIp" => "192.168.1.100", // 客户端IP
    "mchNo" => "你的商户号",        // 商户号
    "mchOrderNo" => "ORDER_" . time(), // 商户订单号
    "notifyUrl" => "https://your-domain.com/notify", // 异步通知地址
    "productId" => "5555",         // 产品ID
    "reqTime" => time() * 1000,    // 请求时间戳（毫秒）
    "subject" => "商品标题",        // 商品标题（可选）
    "body" => "商品描述"           // 商品描述（可选）
];

// 4. 创建订单
$result = $payment->createOrder($orderData);

// 5. 处理结果
if ($result["success"]) {
    $payData = $result["data"]["data"];
    echo "支付链接: " . $payData["payData"];
} else {
    echo "下单失败: " . $result["error"];
}</code></pre>';
echo '</div>';
echo '</div>';

// 参数说明
echo '<div class="section info">';
echo '<h2>📖 参数说明</h2>';
echo '<table style="width: 100%; border-collapse: collapse;">';
echo '<tr style="background-color: #f8f9fa;"><th style="border: 1px solid #ddd; padding: 8px;">参数名</th><th style="border: 1px solid #ddd; padding: 8px;">类型</th><th style="border: 1px solid #ddd; padding: 8px;">必填</th><th style="border: 1px solid #ddd; padding: 8px;">说明</th></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">mchNo</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">商户号</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">amount</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">订单金额（分）</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">mchOrderNo</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">商户订单号（唯一）</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">notifyUrl</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">异步通知地址</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">productId</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">产品ID</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">clientIp</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">客户端IP</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">reqTime</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">请求时间戳（毫秒）</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">sign</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">是</td><td style="border: 1px solid #ddd; padding: 8px;">签名</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">subject</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">否</td><td style="border: 1px solid #ddd; padding: 8px;">商品标题</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">body</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">否</td><td style="border: 1px solid #ddd; padding: 8px;">商品描述</td></tr>';
echo '<tr><td style="border: 1px solid #ddd; padding: 8px;">returnUrl</td><td style="border: 1px solid #ddd; padding: 8px;">String</td><td style="border: 1px solid #ddd; padding: 8px;">否</td><td style="border: 1px solid #ddd; padding: 8px;">同步返回地址</td></tr>';
echo '</table>';
echo '</div>';

echo '</div>
</body>
</html>';
?>
