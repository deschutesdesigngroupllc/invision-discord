# Discord for Invision Community

Discord for Invision Community keeps your Discord server and your Invision Community in sync. Members sign in with their Discord account, Invision Community groups are mapped to Discord roles, and member names and roles are kept up to date automatically. The application also adds managed invite links with optional approval, a sidebar widget for your server, and tools for administrators to sync, add, or remove individual members.

## Features

- **Discord login handler**: members can sign in to or link their account with Discord (OAuth 2.0). You choose whether the Discord username or display name is used as the member's community name.
- **Group to role mapping**: assign a Discord role to each Invision Community group, plus a default role given to every member who joins the server.
- **Automatic sync**: member roles and nicknames are synced on the events you choose (login, profile update, marked as spammer, deleted).
- **Sync options**: keep or remove Discord roles that are not mapped to a group, kick members who disconnect their Discord account, and add linked members who are not yet in the server.
- **Mass sync**: sync every member in batches, with built-in handling of Discord rate limits.
- **Invites**: create invite codes with an optional expiration date, approval requirement, and per-group permissions to use or bypass approval. Members join the server from a front-end invite page.
- **Invite requests**: review, approve, or deny pending requests from the ACP. The ACP menu shows the number of pending requests.
- **Navigation link**: an optional "Discord Invite" menu item that sends members to a default invite code.
- **Widget**: a sidebar and Pages block that shows your Discord server.
- **Member tools**: an ACP member profile block to sync, add, or remove a member, with actions recorded in the member's history.
- **Audit log**: view the Discord server's audit log from the ACP.

## Requirements

- Invision Community 5
- PHP 8.2 or later
- A Discord application (from the [Discord Developer Portal](https://discord.com/developers/applications)) with OAuth 2.0 credentials and a bot token
- A Discord server where you can add the bot
- A valid license key for this application

## Installation

1. Purchase a license and download the application package (`.tar` file) from [Deschutes Design Group](https://deschutesdesigngroup.com).
2. In the Admin Control Panel, go to **System > Site Features > Applications**.
3. Click **Install**, upload the `.tar` file, and follow the prompts.

## Configuration

Go to **Discord > Configuration** in the ACP and complete the configuration wizard:

1. **License Key**: enter your license key to activate this installation.
2. **Configure OAuth 2.0**:
   - Create an application in the [Discord Developer Portal](https://discord.com/developers/applications).
   - Create a Discord login handler in Invision Community using the **Client ID** and **Client Secret** from the application's **OAuth2** tab. The wizard requires this login handler before it can continue.
   - Enter the **Bot Token** from the application's **Bot** tab.
   - To manage server members from Invision Community, enable the **Server Members Intent** on the **Bot** tab.
3. **Setup Server**: keep **Enable Server Integration** on to manage your server (turn it off if you only want Discord sign-in). Use **Add Bot to Server** to invite the bot, then select the **Server**. Make sure the bot's role is at the top of your server's role list.
4. **Define Roles**: choose the default **Role** given to every member who joins the server. Map Discord roles to groups in each group's **Discord** settings tab.

From the Configuration page you can also run **Mass Sync**, or use **Clear Data** to reset all settings and deactivate the license.

Other ACP pages under the **Discord** tab:

- **Automation**: Sync Nicknames, Unassigned Roles (keep or remove), sync Limit (records per batch), Member Sync Events, Kick On Disassociation, and Add Guests To Server.
- **Invites**: create and manage invite codes and their permissions, and set the **Default Invite Code** used by the navigation link.
- **Requests**: approve or deny invite requests.
- **Audit Log**: view the Discord server audit log.

Each page has its own ACP restriction, so you can control which administrators can use it.

## Support

For support, licensing, and other questions, visit [https://deschutesdesigngroup.com](https://deschutesdesigngroup.com).

## License

This is source-available software, free to use. You may install and run it on your own sites and contribute improvements back through issues and pull requests. You may not copy, redistribute, resell, or use any part of it in other works without written permission from Deschutes Design Group LLC. See [LICENSE.md](LICENSE.md) for the full terms.
