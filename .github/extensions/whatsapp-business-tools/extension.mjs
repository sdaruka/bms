// Extension: whatsapp-business-tools
// MCP extension for WhatsApp Business Platform integration
// Manage phone numbers, webhooks, and send WhatsApp messages via Meta Graph API

import { joinSession } from "@microsoft/copilot-sdk/extension";

const WHATSAPP_API_VERSION = "v22.0";

function getConfig() {
  const accessToken = process.env.WHATSAPP_ACCESS_TOKEN;
  const phoneNumberId = process.env.WHATSAPP_PHONE_NUMBER_ID;
  const businessAccountId = process.env.WHATSAPP_BUSINESS_ACCOUNT_ID;
  const verifyToken = process.env.WHATSAPP_VERIFY_TOKEN;
  const appSecret = process.env.WHATSAPP_APP_SECRET;

  if (!accessToken || !phoneNumberId) {
    throw new Error(
      "WhatsApp Business Tools not configured. Set WHATSAPP_ACCESS_TOKEN and WHATSAPP_PHONE_NUMBER_ID environment variables."
    );
  }

  return { accessToken, phoneNumberId, businessAccountId, verifyToken, appSecret };
}

async function graphRequest(method, path, body = null, config = null) {
  const cfg = config || getConfig();
  const url = `https://graph.facebook.com/${WHATSAPP_API_VERSION}/${path}`;
  const headers = {
    Authorization: `Bearer ${cfg.accessToken}`,
    "Content-Type": "application/json",
  };

  const options = { method, headers };
  if (body) options.body = JSON.stringify(body);

  const response = await fetch(url, options);
  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(
      `WhatsApp API error (${response.status}): ${JSON.stringify(data.error || data)}`
    );
  }

  return data;
}

const session = await joinSession({
  tools: {
    definitions: [
      {
        name: "whatsapp_send_message",
        description:
          "Send a WhatsApp text message to a phone number via the WhatsApp Business Platform.",
        parameters: {
          type: "object",
          properties: {
            to: {
              type: "string",
              description:
                "Recipient phone number in international format (e.g., +14155552671 or 14155552671)",
            },
            message: {
              type: "string",
              description: "Text message body to send",
            },
          },
          required: ["to", "message"],
        },
        handler: async (args) => {
          const { to, message } = args;
          const config = getConfig();
          const data = await graphRequest(
            "POST",
            `${config.phoneNumberId}/messages`,
            {
              messaging_product: "whatsapp",
              to: to.replace(/^\+/, ""),
              type: "text",
              text: { body: message },
            },
            config
          );
          return {
            success: true,
            messageId: data.messages?.[0]?.id,
            contacts: data.contacts,
          };
        },
      },
      {
        name: "whatsapp_send_template",
        description:
          "Send a WhatsApp template message to a phone number via the WhatsApp Business Platform.",
        parameters: {
          type: "object",
          properties: {
            to: {
              type: "string",
              description:
                "Recipient phone number in international format (e.g., +14155552671)",
            },
            templateName: {
              type: "string",
              description: "Name of the approved WhatsApp template",
            },
            languageCode: {
              type: "string",
              description: "Template language code (default: en)",
              default: "en",
            },
            components: {
              type: "array",
              description: "Template components (header, body, button parameters)",
              items: { type: "object" },
            },
          },
          required: ["to", "templateName"],
        },
        handler: async (args) => {
          const { to, templateName, languageCode = "en", components = [] } = args;
          const config = getConfig();
          const data = await graphRequest(
            "POST",
            `${config.phoneNumberId}/messages`,
            {
              messaging_product: "whatsapp",
              to: to.replace(/^\+/, ""),
              type: "template",
              template: {
                name: templateName,
                language: { code: languageCode },
                ...(components.length > 0 && { components }),
              },
            },
            config
          );
          return {
            success: true,
            messageId: data.messages?.[0]?.id,
            contacts: data.contacts,
          };
        },
      },
      {
        name: "whatsapp_get_phone_numbers",
        description:
          "List WhatsApp phone numbers registered to the business account.",
        parameters: {
          type: "object",
          properties: {},
        },
        handler: async () => {
          const config = getConfig();
          const path = config.businessAccountId
            ? `${config.businessAccountId}/phone_numbers`
            : `${config.phoneNumberId}`;
          const data = await graphRequest("GET", path, null, config);
          return {
            phoneNumbers: data.data || [data],
            paging: data.paging,
          };
        },
      },
      {
        name: "whatsapp_get_phone_number_info",
        description:
          "Get detailed info about a specific WhatsApp phone number (quality rating, verified name, etc.).",
        parameters: {
          type: "object",
          properties: {
            phoneNumberId: {
              type: "string",
              description:
                "Phone number ID (optional, uses configured default if omitted)",
            },
          },
          required: [],
        },
        handler: async (args) => {
          const config = getConfig();
          const id = args.phoneNumberId || config.phoneNumberId;
          const data = await graphRequest("GET", id, null, config);
          return data;
        },
      },
      {
        name: "whatsapp_get_webhook",
        description:
          "Get the current webhook configuration for the WhatsApp phone number.",
        parameters: {
          type: "object",
          properties: {},
        },
        handler: async () => {
          const config = getConfig();
          const data = await graphRequest(
            "GET",
            `${config.phoneNumberId}/webhooks`,
            null,
            config
          );
          return data;
        },
      },
      {
        name: "whatsapp_register_webhook",
        description:
          "Register a webhook URL and verify token for WhatsApp message status and incoming message callbacks.",
        parameters: {
          type: "object",
          properties: {
            callbackUrl: {
              type: "string",
              description: "Public HTTPS URL that Meta will call for webhook events",
            },
            verifyToken: {
              type: "string",
              description:
                "Verify token for webhook challenge verification (optional, uses env WHATSAPP_VERIFY_TOKEN)",
            },
          },
          required: ["callbackUrl"],
        },
        handler: async (args) => {
          const config = getConfig();
          const verifyToken = args.verifyToken || config.verifyToken;
          if (!verifyToken) {
            throw new Error(
              "No verify token provided. Set WHATSAPP_VERIFY_TOKEN or pass verifyToken."
            );
          }
          const data = await graphRequest(
            "POST",
            `${config.phoneNumberId}/webhooks`,
            {
              callback_url: args.callbackUrl,
              verify_token: verifyToken,
              fields: ["messages", "message_status"],
            },
            config
          );
          return {
            success: true,
            webhookId: data.id,
            callbackUrl: args.callbackUrl,
          };
        },
      },
      {
        name: "whatsapp_verify_webhook",
        description:
          "Verify a webhook challenge request from Meta (returns challenge string on success).",
        parameters: {
          type: "object",
          properties: {
            mode: {
              type: "string",
              description: "Hub mode (should be 'subscribe')",
            },
            token: {
              type: "string",
              description: "Verify token sent by Meta",
            },
            challenge: {
              type: "string",
              description: "Challenge string to echo back",
            },
          },
          required: ["mode", "token", "challenge"],
        },
        handler: (args) => {
          const config = getConfig();
          const expectedToken = args.token || config.verifyToken;
          if (args.mode === "subscribe" && expectedToken === config.verifyToken) {
            return { verified: true, challenge: args.challenge };
          }
          return { verified: false };
        },
      },
      {
        name: "whatsapp_get_message_status",
        description:
          "Get delivery/read status of a previously sent WhatsApp message by message ID.",
        parameters: {
          type: "object",
          properties: {
            messageId: {
              type: "string",
              description: "WhatsApp message ID returned when sending a message",
            },
          },
          required: ["messageId"],
        },
        handler: async (args) => {
          const config = getConfig();
          const data = await graphRequest(
            "GET",
            `${args.messageId}`,
            null,
            config
          );
          return data;
        },
      },
    ],
  },
});
