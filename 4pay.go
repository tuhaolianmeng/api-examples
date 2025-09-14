package main

import (
	"bytes"
	"crypto/md5"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"sort"
	"strings"
	"time"
)

// PaymentOrder 支付订单结构体
type PaymentOrder struct {
	apiURL string
	apiKey string
}

// NewPaymentOrder 创建新的支付订单实例
func NewPaymentOrder() *PaymentOrder {
	return &PaymentOrder{
		apiURL: "",
		apiKey: "",
	}
}

// SetAPIKey 设置API密钥
func (p *PaymentOrder) SetAPIKey(apiKey string) {
	p.apiKey = apiKey
}

// SetAPIURL 设置API地址
func (p *PaymentOrder) SetAPIURL(apiURL string) {
	p.apiURL = apiURL
}

// GenerateSign 生成签名
func (p *PaymentOrder) GenerateSign(params map[string]interface{}, apiKey string) string {
	// 1. 过滤空值参数
	filteredParams := make(map[string]interface{})
	for k, v := range params {
		if v != nil && fmt.Sprintf("%v", v) != "" {
			filteredParams[k] = v
		}
	}

	// 2. 按照参数名ASCII码从小到大排序（字典序）
	var keys []string
	for k := range filteredParams {
		keys = append(keys, k)
	}
	sort.Strings(keys)

	// 3. 拼接成URL键值对格式
	var signParts []string
	for _, k := range keys {
		signParts = append(signParts, fmt.Sprintf("%s=%v", k, filteredParams[k]))
	}
	signString := strings.Join(signParts, "&")

	// 4. 添加商户密钥
	signString += "&key=" + apiKey

	// 5. MD5加密并转大写
	hash := md5.Sum([]byte(signString))
	return strings.ToUpper(fmt.Sprintf("%x", hash))
}

// CreateOrder 创建支付订单
func (p *PaymentOrder) CreateOrder(orderData map[string]interface{}) (map[string]interface{}, error) {
	// 生成签名
	sign := p.GenerateSign(orderData, p.apiKey)
	orderData["sign"] = sign

	// 发送HTTP请求
	return p.SendHTTPRequest(p.apiURL, orderData)
}

// SendHTTPRequest 发送HTTP请求
func (p *PaymentOrder) SendHTTPRequest(url string, data map[string]interface{}) (map[string]interface{}, error) {
	// 将数据转换为JSON
	jsonData, err := json.Marshal(data)
	if err != nil {
		return nil, fmt.Errorf("JSON编码失败: %v", err)
	}

	// 创建HTTP请求
	req, err := http.NewRequest("POST", url, bytes.NewBuffer(jsonData))
	if err != nil {
		return nil, fmt.Errorf("创建请求失败: %v", err)
	}

	// 设置请求头
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("User-Agent", "PaymentOrder/1.0")

	// 创建HTTP客户端
	client := &http.Client{
		Timeout: 30 * time.Second,
	}

	// 发送请求
	resp, err := client.Do(req)
	if err != nil {
		return nil, fmt.Errorf("HTTP请求失败: %v", err)
	}
	defer resp.Body.Close()

	// 读取响应
	body, err := io.ReadAll(resp.Body)
	if err != nil {
		return nil, fmt.Errorf("读取响应失败: %v", err)
	}

	// 解析JSON响应
	var responseData map[string]interface{}
	if err := json.Unmarshal(body, &responseData); err != nil {
		return map[string]interface{}{
			"success":       false,
			"error":         fmt.Sprintf("JSON解析失败: %v", err),
			"raw_response":  string(body),
		}, nil
	}

	return map[string]interface{}{
		"success":      resp.StatusCode == 200,
		"http_code":    resp.StatusCode,
		"data":         responseData,
		"raw_response": string(body),
	}, nil
}

func main() {
	fmt.Println("=== 商户支付对接示例 - Go版本 ===\n")

	// 创建支付对象
	payment := NewPaymentOrder()

	// 商户配置 - 请修改这些参数
	mchNo := "M20250616428537"                    // 商户号
	apiKey := "test_api_key_for_merchant"         // 商户API密钥
	apiURL := "https://tg.74444444.xyz/api/pay/order/" // API地址

	// 设置配置
	payment.SetAPIKey(apiKey)
	payment.SetAPIURL(apiURL)

	// 订单数据
	orderData := map[string]interface{}{
		"amount":      "20000",                        // 金额（分）
		"clientIp":    "192.168.1.100",               // 客户端IP
		"mchNo":       mchNo,                          // 商户号
		"mchOrderNo":  fmt.Sprintf("GO_%d", time.Now().UnixNano()/1e6), // 商户订单号
		"notifyUrl":   "https://your-domain.com/notify", // 异步通知地址
		"productId":   "1777",                         // 产品ID
		"reqTime":     time.Now().UnixNano() / 1e6,    // 请求时间戳（毫秒）
		"subject":     "测试商品",                       // 商品标题（可选）
		"body":        "测试商品描述",                    // 商品描述（可选）
		"returnUrl":   "https://your-domain.com/return", // 同步返回地址（可选）
		"userId":      "user123",                      // 用户ID（可选）
		"extParam":    "extra_data",                   // 扩展参数（可选）
	}

	fmt.Println("📋 请求信息:")
	fmt.Printf("请求URL: %s\n", apiURL)
	fmt.Printf("商户号: %s\n", mchNo)
	
	// 打印请求数据
	orderDataJSON, _ := json.MarshalIndent(orderData, "", "  ")
	fmt.Printf("请求数据: %s\n", string(orderDataJSON))
	fmt.Println()

	// 创建订单
	result, err := payment.CreateOrder(orderData)
	if err != nil {
		fmt.Printf("💥 异常: %v\n", err)
		return
	}

	if success, ok := result["success"].(bool); ok && success {
		fmt.Println("✅ 下单成功！")
		fmt.Printf("HTTP状态码: %v\n", result["http_code"])
		
		// 打印响应数据
		if data, ok := result["data"].(map[string]interface{}); ok {
			responseJSON, _ := json.MarshalIndent(data, "", "  ")
			fmt.Printf("响应数据: %s\n", string(responseJSON))
			
			// 处理成功响应
			if code, ok := data["code"].(float64); ok && code == 0 {
				if payData, ok := data["data"].(map[string]interface{}); ok {
					fmt.Println()
					fmt.Println("🎯 支付信息:")
					fmt.Printf("支付链接: %v\n", payData["payData"])
					fmt.Printf("平台订单号: %v\n", payData["payOrderId"])
					fmt.Printf("商户订单号: %v\n", payData["mchOrderNo"])
					fmt.Printf("订单金额: %v分\n", payData["amount"])
				} else {
					fmt.Printf("data字段不是对象: %v\n", data["data"])
				}
			} else {
				fmt.Printf("业务错误: %v\n", data["msg"])
			}
		} else {
			fmt.Printf("响应数据解析失败: %v\n", result["data"])
		}
	} else {
		fmt.Println("❌ 下单失败！")
		if errorMsg, ok := result["error"].(string); ok {
			fmt.Printf("错误信息: %s\n", errorMsg)
		}
		if rawResp, ok := result["raw_response"].(string); ok {
			fmt.Printf("原始响应: %s\n", rawResp)
		}
	}
}
