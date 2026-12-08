#include <Arduino.h>
#include <WiFi.h>
#include <PubSubClient.h>
#include <DHT.h>
#include <ArduinoJson.h>

// Configurações do DHT22
#define DHT_PIN 4
#define DHT_TYPE DHT22

DHT dht(DHT_PIN, DHT_TYPE);

#define SENSOR_UMIDADE_SOLO_POWER 5
#define SENSOR_UMIDADE_SOLO 6

#if __has_include("config.h")
#include "config.h"
#else
#include "config.example.h"
#endif

WiFiClient wifiClient;
PubSubClient mqtt(wifiClient);

// Controle de tempo
unsigned long ultimaTentativaLeitura = 0;
unsigned long ultimoEnvio = 0;
unsigned long ultimoHeartbeat = 0;
unsigned long ultimaTentativaMQTT = 0;
unsigned long ultimaTentativaWiFi = 0;

// Intervalos
unsigned long intervaloLeitura = 60000;
bool jaEnviouLeitura = false;
bool wifiConectado = false;
bool configuracaoValida = false;

const unsigned long INTERVALO_HEARTBEAT = 10000;
const unsigned long INTERVALO_RECONEXAO = 5000;
const unsigned long INTERVALO_MINIMO_DHT = 2000;

// Tópicos MQTT
const char *TOPICO_DADOS = "estufa/dados";
const char *TOPICO_CONFIG = "estufa/config";
const char *TOPICO_HEARTBEAT = "estufa/heartbeat";

void conectarWiFi()
{
    Serial.println("Conectando ao Wi-Fi...");
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
}

void conectarMQTT()
{
    Serial.print("Conectando ao broker... ");

    if (mqtt.connect(
            "ESP32S3_Estufa",
            MQTT_USER,
            MQTT_PASSWORD))
    {
        Serial.println("Conectado!");

        if (!mqtt.subscribe(TOPICO_CONFIG))
        {
            Serial.println("Falha ao assinar estufa/config.");
        }

        if (!mqtt.publish(TOPICO_HEARTBEAT, "online"))
        {
            Serial.println("Falha ao publicar em estufa/heartbeat.");
        }

        ultimoHeartbeat = millis();
    }
    else
    {
        Serial.printf("Falha na conexão MQTT (estado %d).\n", mqtt.state());
    }
}

void receberMensagem(char *topic, byte *payload, unsigned int length)
{
    Serial.print("Mensagem recebida no tópico: ");
    Serial.println(topic);

    JsonDocument doc;

    DeserializationError erro = deserializeJson(doc, payload, length);

    if (erro)
    {
        Serial.println("Erro ao interpretar JSON!");
        return;
    }

    if (!doc["intervalo_leitura"].is<unsigned long>())
    {
        Serial.println("Configuração ignorada: intervalo_leitura deve ser um inteiro em milissegundos.");
        return;
    }

    const unsigned long novoIntervalo = doc["intervalo_leitura"];
    if (novoIntervalo < INTERVALO_MINIMO_DHT || novoIntervalo > 3600000)
    {
        Serial.println("Configuração ignorada: use um intervalo entre 2000 e 3600000 ms.");
        return;
    }

    intervaloLeitura = novoIntervalo;
    Serial.printf("Intervalo de leitura aplicado: %lu ms.\n", intervaloLeitura);
}

void enviarHeartbeat()
{
    if (millis() - ultimoHeartbeat >= INTERVALO_HEARTBEAT)
    {
        ultimoHeartbeat = millis();
        if (!mqtt.publish(TOPICO_HEARTBEAT, "online"))
        {
            Serial.println("Falha ao publicar em estufa/heartbeat.");
        }
    }
}

void enviarDados()
{
    const unsigned long agora = millis();
    if (agora - ultimaTentativaLeitura < INTERVALO_MINIMO_DHT || (jaEnviouLeitura && agora - ultimoEnvio < intervaloLeitura))
    {
        return;
    }

    ultimaTentativaLeitura = agora;

    float temperatura = dht.readTemperature();
    float umidade = dht.readHumidity();
    int umidadeSolo = analogRead(SENSOR_UMIDADE_SOLO);

    digitalWrite(SENSOR_UMIDADE_SOLO_POWER, HIGH);
    delay(100);
    umidadeSolo = analogRead(SENSOR_UMIDADE_SOLO);
    digitalWrite(SENSOR_UMIDADE_SOLO_POWER, LOW);

    if (isnan(temperatura) || isnan(umidade))
    {
        Serial.println("DHT22 sem leitura válida. Confira a alimentação e o fio de dados no GPIO 4.");
    }

    JsonDocument doc;

    doc["temperatura"] = temperatura;
    doc["umidade"] = umidade;
    doc["umidade_solo"] = umidadeSolo;

    String payload;
    serializeJson(doc, payload);

    if (mqtt.publish(TOPICO_DADOS, payload.c_str()))
    {
        ultimoEnvio = millis();
        jaEnviouLeitura = true;
        Serial.printf("Envio para %s (tempo ligado: %lu ms, intervalo: %lu ms): %s\n",
                      TOPICO_DADOS, ultimoEnvio, intervaloLeitura, payload.c_str());
    }
    else
    {
        Serial.printf("Falha ao enviar para %s (estado MQTT %d).\n", TOPICO_DADOS, mqtt.state());
    }
}

void setup()
{
    Serial.begin(115200);

    configuracaoValida = strcmp(WIFI_SSID, "SUA_REDE_WIFI") != 0 && strcmp(WIFI_PASSWORD, "SUA_SENHA_WIFI") != 0 && strcmp(MQTT_SERVER, "IP_DO_BROKER") != 0 && strcmp(MQTT_PASSWORD, "SUA_SENHA_MQTT") != 0;

    if (!configuracaoValida)
    {
        return;
    }

    dht.begin();

    pinMode(SENSOR_UMIDADE_SOLO_POWER, OUTPUT);
    pinMode(SENSOR_UMIDADE_SOLO, INPUT);

    WiFi.mode(WIFI_STA);
    WiFi.setAutoReconnect(true);

    conectarWiFi();

    mqtt.setServer(MQTT_SERVER, MQTT_PORT);
    mqtt.setCallback(receberMensagem);
    mqtt.setKeepAlive(15);
    mqtt.setSocketTimeout(3);
}

void loop()
{
    unsigned long agora = millis();

    if (!configuracaoValida)
    {
        Serial.println("Preencha os dados de Wi-Fi e MQTT em firmware/include/config.h.");
        delay(5000);
        return;
    }

    if (WiFi.status() != WL_CONNECTED)
    {
        wifiConectado = false;
        if (agora - ultimaTentativaWiFi >= INTERVALO_RECONEXAO)
        {
            ultimaTentativaWiFi = agora;
            Serial.printf("Wi-Fi sem conexão (estado %d). Tentando novamente.\n", WiFi.status());
            WiFi.reconnect();
        }

        return;
    }

    if (!wifiConectado)
    {
        wifiConectado = true;
        Serial.print("Wi-Fi conectado. IP do ESP32: ");
        Serial.println(WiFi.localIP());
        Serial.printf("Broker MQTT: %s:%d\n", MQTT_SERVER, MQTT_PORT);
        ultimaTentativaMQTT = agora - INTERVALO_RECONEXAO;
    }

    if (!mqtt.connected())
    {
        if (agora - ultimaTentativaMQTT >= INTERVALO_RECONEXAO)
        {
            ultimaTentativaMQTT = agora;
            conectarMQTT();
        }

        return;
    }

    if (!mqtt.loop())
    {
        Serial.printf("Conexão MQTT perdida (estado %d).\n", mqtt.state());
        return;
    }

    enviarHeartbeat();

    enviarDados();
}
