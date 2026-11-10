/*
 * This file is part of WSC Sulu WalkerOS Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

// Entry point of the admin UI: the webspace tab "WalkerOS" is a custom view.
import {viewRegistry} from 'sulu-admin-bundle/containers';
import {initializer} from 'sulu-admin-bundle/services';
import {adminConfig} from './adminConfig';
import WebspaceTaggingForm from './views/WebspaceTaggingForm/WebspaceTaggingForm';

// Names match WebspaceTaggingAdmin::FORM_VIEW and WebspaceTaggingAdmin::CONFIG_KEY
viewRegistry.add('wsc_sulu_walkeros.webspace_tagging', WebspaceTaggingForm);

initializer.addUpdateConfigHook('wsc_sulu_walkeros', (config) => {
    adminConfig.webspaceTaggingEndpoint = config.endpoints.webspaceTagging;
});
