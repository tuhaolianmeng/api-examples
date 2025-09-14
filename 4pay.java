package com.mycompany;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.util.*;

/**
 * 商户支付对接示例 - Java版本
 * 签名规则：所有非空参数值的参数按照参数名ASCII码从小到大排序（字典序），
 * 使用URL键值对的格式拼接成明文字符串后，使用MD5加密生成签名串（32位大写）
 */
public class App {

    private String apiUrl = "";
    private String apiKey = ""; // 商户API密钥

    /**
     * 设置API密钥
     * @param apiKey 商户API密钥
     */
    public void setApiKey(String apiKey) {
        this.apiKey = apiKey;
    }

    /**
     * 设置API地址
     * @param apiUrl API地址
     */
    public void setApiUrl(String apiUrl) {
        this.apiUrl = apiUrl;
    }

    /**
     * 生成签名
     * @param params 参数Map
     * @param apiKey 商户API密钥
     * @return 签名字符串（32位大写）
     */
    public String generateSign(Map<String, Object> params, String apiKey) {
        // 1. 过滤空值参数
        Map<String, Object> filteredParams = new HashMap<>();
        for (Map.Entry<String, Object> entry : params.entrySet()) {
            if (entry.getValue() != null && !entry.getValue().toString().isEmpty()) {
                filteredParams.put(entry.getKey(), entry.getValue());
            }
        }

        // 2. 按照参数名ASCII码从小到大排序（字典序）
        TreeMap<String, Object> sortedParams = new TreeMap<>(filteredParams);

        // 3. 拼接成URL键值对格式
        StringBuilder signString = new StringBuilder();
        for (Map.Entry<String, Object> entry : sortedParams.entrySet()) {
            signString.append(entry.getKey()).append("=").append(entry.getValue()).append("&");
        }

        // 4. 添加商户密钥
        signString.append("key=").append(apiKey);

        // 5. MD5加密并转大写
        String sign = md5(signString.toString()).toUpperCase();

        return sign;
    }

    /**
     * MD5加密
     * @param input 输入字符串
     * @return MD5加密后的字符串
     */
    private String md5(String input) {
        try {
            MessageDigest md = MessageDigest.getInstance("MD5");
            byte[] messageDigest = md.digest(input.getBytes(StandardCharsets.UTF_8));
            StringBuilder hexString = new StringBuilder();
            for (byte b : messageDigest) {
                String hex = Integer.toHexString(0xff & b);
                if (hex.length() == 1) {
                    hexString.append('0');
                }
                hexString.append(hex);
            }
            return hexString.toString();
        } catch (NoSuchAlgorithmException e) {
            throw new RuntimeException("MD5算法不可用", e);
        }
    }

    /**
     * 创建支付订单
     * @param orderData 订单数据
     * @return 响应结果
     */
    public Map<String, Object> createOrder(Map<String, Object> orderData) {
        // 生成签名
        String sign = generateSign(orderData, apiKey);
        orderData.put("sign", sign);

        // 发送HTTP请求
        return sendHttpRequest(apiUrl, orderData);
    }

    /**
     * 发送HTTP请求
     * @param url 请求URL
     * @param data 请求数据
     * @return 响应结果
     */
    private Map<String, Object> sendHttpRequest(String url, Map<String, Object> data) {
        Map<String, Object> result = new HashMap<>();

        try {
            URL requestUrl = new URL(url);
            HttpURLConnection connection = (HttpURLConnection) requestUrl.openConnection();

            // 设置请求方法和头部
            connection.setRequestMethod("POST");
            connection.setRequestProperty("Content-Type", "application/json");
            connection.setRequestProperty("Accept", "application/json");
            connection.setRequestProperty("User-Agent", "PaymentOrder/1.0");
            connection.setConnectTimeout(10000);
            connection.setReadTimeout(30000);
            connection.setDoOutput(true);

            // 发送JSON数据
            String jsonData = mapToJson(data);
            try (OutputStream os = connection.getOutputStream()) {
                byte[] input = jsonData.getBytes(StandardCharsets.UTF_8);
                os.write(input, 0, input.length);
            }

            // 读取响应
            int responseCode = connection.getResponseCode();
            StringBuilder response = new StringBuilder();

            try (BufferedReader br = new BufferedReader(new InputStreamReader(
                    responseCode >= 200 && responseCode < 300 ?
                    connection.getInputStream() : connection.getErrorStream(),
                    StandardCharsets.UTF_8))) {
                String responseLine;
                while ((responseLine = br.readLine()) != null) {
                    response.append(responseLine.trim());
                }
            }

            result.put("success", responseCode == 200);
            result.put("http_code", responseCode);
            result.put("raw_response", response.toString());

            // 尝试解析JSON，如果失败则返回原始响应
            try {
                result.put("data", jsonToMap(response.toString()));
            } catch (Exception e) {
                result.put("data", response.toString());
                result.put("parse_error", e.getMessage());
            }

        } catch (IOException e) {
            result.put("success", false);
            result.put("error", "HTTP请求失败: " + e.getMessage());
        }

        return result;
    }

    /**
     * Map转JSON字符串（简单实现）
     * @param map 数据Map
     * @return JSON字符串
     */
    private String mapToJson(Map<String, Object> map) {
        StringBuilder json = new StringBuilder();
        json.append("{");

        boolean first = true;
        for (Map.Entry<String, Object> entry : map.entrySet()) {
            if (!first) {
                json.append(",");
            }
            json.append("\"").append(entry.getKey()).append("\":");

            Object value = entry.getValue();
            if (value instanceof String) {
                json.append("\"").append(value).append("\"");
            } else {
                json.append(value);
            }
            first = false;
        }

        json.append("}");
        return json.toString();
    }

    /**
     * JSON字符串转Map（改进的实现）
     * @param json JSON字符串
     * @return Map对象
     */
    private Map<String, Object> jsonToMap(String json) {
        Map<String, Object> map = new HashMap<>();
        try {
            json = json.trim();
            if (json.startsWith("{") && json.endsWith("}")) {
                json = json.substring(1, json.length() - 1);

                // 处理嵌套的JSON对象
                List<String> pairs = new ArrayList<>();
                int braceCount = 0;
                int start = 0;

                for (int i = 0; i < json.length(); i++) {
                    char c = json.charAt(i);
                    if (c == '{') braceCount++;
                    else if (c == '}') braceCount--;
                    else if (c == ',' && braceCount == 0) {
                        pairs.add(json.substring(start, i));
                        start = i + 1;
                    }
                }
                pairs.add(json.substring(start));

                for (String pair : pairs) {
                    int colonIndex = pair.indexOf(':');
                    if (colonIndex > 0) {
                        String key = pair.substring(0, colonIndex).trim().replaceAll("\"", "");
                        String value = pair.substring(colonIndex + 1).trim();

                        // 处理嵌套对象
                        if (value.startsWith("{") && value.endsWith("}")) {
                            map.put(key, jsonToMap(value));
                        } else if (value.startsWith("\"") && value.endsWith("\"")) {
                            map.put(key, value.substring(1, value.length() - 1));
                        } else {
                            map.put(key, value);
                        }
                    }
                }
            }
        } catch (Exception e) {
            throw new RuntimeException("JSON解析失败: " + e.getMessage(), e);
        }
        return map;
    }

    /**
     * 主方法 - 测试支付下单
     */
    public static void main(String[] args) {
        System.out.println("=== 商户支付对接示例 - Java版本 ===\n");

        try {
            App payment = new App();

            // 商户配置 - 请修改这些参数
            String mchNo = "M20250616428537";                    // 商户号
            String apiKey = "test_api_key_for_merchant"; // 商户API密钥
            String apiUrl = "https://api.domain.xyz/api/pay/order/"; // API地址

            // 设置配置
            payment.setApiKey(apiKey);
            payment.setApiUrl(apiUrl);

            // 订单数据
            Map<String, Object> orderData = new HashMap<>();
            orderData.put("amount", "20000");           // 金额（分）
            orderData.put("clientIp", "192.168.1.100"); // 客户端IP
            orderData.put("mchNo", mchNo);              // 商户号
            orderData.put("mchOrderNo", "JAVA_" + System.currentTimeMillis()); // 商户订单号
            orderData.put("notifyUrl", "https://your-domain.com/notify"); // 异步通知地址
            orderData.put("productId", "1777");          // 产品ID
            orderData.put("reqTime", System.currentTimeMillis()); // 请求时间戳（毫秒）
            orderData.put("subject", "测试商品");         // 商品标题（可选）
            orderData.put("body", "测试商品描述");        // 商品描述（可选）
            orderData.put("returnUrl", "https://your-domain.com/return"); // 同步返回地址（可选）
            orderData.put("userId", "user123");          // 用户ID（可选）
            orderData.put("extParam", "extra_data");     // 扩展参数（可选）

            System.out.println("📋 请求信息:");
            System.out.println("请求URL: " + apiUrl);
            System.out.println("商户号: " + mchNo);
            System.out.println("请求数据: " + payment.mapToJson(orderData));
            System.out.println();

            // 创建订单
            Map<String, Object> result = payment.createOrder(orderData);

            if ((Boolean) result.get("success")) {
                System.out.println("✅ 下单成功！");
                System.out.println("HTTP状态码: " + result.get("http_code"));
                System.out.println("原始响应: " + result.get("raw_response"));

                // 安全地处理响应数据
                Object dataObj = result.get("data");
                if (dataObj instanceof Map) {
                    Map<String, Object> responseData = (Map<String, Object>) dataObj;
                    System.out.println("解析后的数据: " + payment.mapToJson(responseData));

                    // 处理成功响应
                    Object codeObj = responseData.get("code");
                    if (codeObj != null && "0".equals(codeObj.toString())) {
                        Object dataDataObj = responseData.get("data");
                        if (dataDataObj instanceof Map) {
                            Map<String, Object> payData = (Map<String, Object>) dataDataObj;
                            System.out.println();
                            System.out.println("🎯 支付信息:");
                            System.out.println("支付链接: " + payData.get("payData"));
                            System.out.println("平台订单号: " + payData.get("payOrderId"));
                            System.out.println("商户订单号: " + payData.get("mchOrderNo"));
                            System.out.println("订单金额: " + payData.get("amount") + "分");
                        } else {
                            System.out.println("data字段不是对象: " + dataDataObj);
                        }
                    } else {
                        System.out.println("业务错误: " + responseData.get("msg"));
                    }
                } else {
                    System.out.println("响应数据解析失败: " + dataObj);
                    if (result.containsKey("parse_error")) {
                        System.out.println("解析错误: " + result.get("parse_error"));
                    }
                }
            } else {
                System.out.println("❌ 下单失败！");
                System.out.println("错误信息: " + result.get("error"));
                System.out.println("原始响应: " + result.get("raw_response"));
            }

        } catch (Exception e) {
            System.out.println("💥 异常: " + e.getMessage());
            e.printStackTrace();
        }

    }
}
