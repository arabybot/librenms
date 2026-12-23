# ArabyBot (WhatsApp)

[ArabyBot](https://arabybot.com/?lang=en) sends the alert to a WhatsApp number
through the official WhatsApp Business API. The message comes from your company's
own WhatsApp number, so there is no phone to keep connected.

## Setup

1. Connect your WhatsApp Business number in ArabyBot, and create a send key under
   Developer tools.
2. Create a message template in the category *utility* with two variables, and wait
   until WhatsApp approves it. WhatsApp delivers a message at any hour only when it
   uses an approved template. For example, name it `server_alert`:

    ```text
    Server alert: {{1}}
    Details: {{2}}
    Sent by your monitoring system.
    ```

3. Create the alert transport in LibreNMS and give these values:

| Config | Example |
| ------ | ------- |
| Send Key | abk_xxxxxxxxxxxxxxxxxxxxxxxx |
| WhatsApp Number | +20 100 123 4567 |
| Template | server_alert |
| Template Language | en |

To alert more than one person, add one transport for each number.

The first variable is the title of the alert, and the second variable is its text.
WhatsApp refuses line breaks inside a variable, so the transport joins the lines
with `;` and cuts a text of more than 600 characters. A short
[alert template](../Templates.md) gives the best message.

[ArabyBot API documentation](https://arabybot.com/developers?lang=en)
