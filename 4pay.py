# -*- coding: utf-8 -*-
# 2025/9/14/0014
# !/usr/bin/env python3
# -*- coding: utf-8 -*-

"""
商户支付对接示例 - Python版本
签名规则：所有非空参数值的参数按照参数名ASCII码从小到大排序（字典序），
使用URL键值对的格式拼接成明文字符串后，使用MD5加密生成签名串（32位大写）
"""

import json
import hashlib
import time
import requests
from urllib.parse import urlencode


class PaymentOrder:
    def __init__(self):
        self.api_url = ""
        self.api_key = ""  # 商户API密钥

    def set_api_key(self, api_key):
        """设置API密钥"""
        self.api_key = api_key

    def set_api_url(self, api_url):
        """设置API地址"""
        self.api_url = api_url

    def generate_sign(self, params, api_key):
        """
        生成签名
        :param params: 参数字典
        :param api_key: 商户API密钥
        :return: 签名字符串（32位大写）
        """
        # 1. 过滤空值参数
        filtered_params = {k: v for k, v in params.items()
                           if v is not None and str(v).strip() != ''}

        # 2. 按照参数名ASCII码从小到大排序（字典序）
        sorted_params = sorted(filtered_params.items())

        # 3. 拼接成URL键值对格式
        sign_string = '&'.join([f"{k}={v}" for k, v in sorted_params])

        # 4. 添加商户密钥
        sign_string += f"&key={api_key}"

        # 5. MD5加密并转大写
        sign = hashlib.md5(sign_string.encode('utf-8')).hexdigest().upper()

        return sign

    def create_order(self, order_data):
        """
        创建支付订单
        :param order_data: 订单数据
        :return: 响应结果
        """
        # 生成签名
        sign = self.generate_sign(order_data, self.api_key)
        order_data['sign'] = sign

        # 发送HTTP请求
        return self.send_http_request(self.api_url, order_data)

    def send_http_request(self, url, data):
        """
        发送HTTP请求
        :param url: 请求URL
        :param data: 请求数据
        :return: 响应结果
        """
        try:
            # 设置请求头
            headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'User-Agent': 'PaymentOrder/1.0'
            }

            # 发送POST请求
            response = requests.post(
                url,
                json=data,
                headers=headers,
                timeout=30
            )

            result = {
                'success': response.status_code == 200,
                'http_code': response.status_code,
                'data': response.json() if response.status_code == 200 else None,
                'raw_response': response.text
            }

            return result

        except requests.exceptions.RequestException as e:
            return {
                'success': False,
                'error': f'HTTP请求失败: {str(e)}'
            }
        except json.JSONDecodeError as e:
            return {
                'success': False,
                'error': f'JSON解析失败: {str(e)}',
                'raw_response': response.text if 'response' in locals() else ''
            }


def main():
    """主函数 - 测试支付下单"""
    print("=== 商户支付对接示例 - Python版本 ===\n")

    try:
        payment = PaymentOrder()

        # 商户配置 - 请修改这些参数
        mch_no = "M20250616428537"  # 商户号
        api_key = "test_api_key_for_merchant"  # 商户API密钥
        api_url = "https://api.domain.xyz/api/pay/order/"  # API地址

        # 设置配置
        payment.set_api_key(api_key)
        payment.set_api_url(api_url)

        # 订单数据
        order_data = {
            'amount': '20000',  # 金额（分）
            'clientIp': '192.168.1.100',  # 客户端IP
            'mchNo': mch_no,  # 商户号
            'mchOrderNo': f'PYTHON_{int(time.time() * 1000)}',  # 商户订单号
            'notifyUrl': 'https://your-domain.com/notify',  # 异步通知地址
            'productId': '1777',  # 产品ID
            'reqTime': int(time.time() * 1000),  # 请求时间戳（毫秒）
            'subject': '测试商品',  # 商品标题（可选）
            'body': '测试商品描述',  # 商品描述（可选）
            'returnUrl': 'https://your-domain.com/return',  # 同步返回地址（可选）
            'userId': 'user123',  # 用户ID（可选）
            'extParam': 'extra_data'  # 扩展参数（可选）
        }

        print("📋 请求信息:")
        print(f"请求URL: {api_url}")
        print(f"商户号: {mch_no}")
        print(f"请求数据: {json.dumps(order_data, ensure_ascii=False, indent=2)}")
        print()

        # 创建订单
        result = payment.create_order(order_data)

        if result['success']:
            print("✅ 下单成功！")
            print(f"HTTP状态码: {result['http_code']}")
            print(f"响应数据: {json.dumps(result['data'], ensure_ascii=False, indent=2)}")

            # 处理成功响应
            response_data = result['data']
            if response_data and response_data.get('code') == 0:
                pay_data = response_data.get('data', {})
                print()
                print("🎯 支付信息:")
                print(f"支付链接: {pay_data.get('payData')}")
                print(f"平台订单号: {pay_data.get('payOrderId')}")
                print(f"商户订单号: {pay_data.get('mchOrderNo')}")
                print(f"订单金额: {pay_data.get('amount')}分")
            else:
                print(f"业务错误: {response_data.get('msg', '未知错误')}")
        else:
            print("❌ 下单失败！")
            print(f"错误信息: {result.get('error', '未知错误')}")
            if 'raw_response' in result:
                print(f"原始响应: {result['raw_response']}")

    except Exception as e:
        print(f"💥 异常: {str(e)}")
        import traceback
        traceback.print_exc()


if __name__ == "__main__":
    main()
