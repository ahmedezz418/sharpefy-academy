// Offline, tree-shaken Iconify registry powered by unplugin-icons.
// Core icons used in navigation, shell, auth, and dashboards (kept lean for <170 KiB / <230 KiB bundle budgets).

import SolarWidget2 from '~icons/solar/widget-2-bold-duotone';
import SolarBook from '~icons/solar/book-bold-duotone';
import SolarBook2 from '~icons/solar/book-2-bold-duotone';
import SolarFolder from '~icons/solar/folder-bold-duotone';
import SolarCalendar from '~icons/solar/calendar-bold-duotone';
import SolarClipboardCheck from '~icons/solar/clipboard-check-bold-duotone';
import SolarDiploma from '~icons/solar/diploma-bold-duotone';
import SolarUsersGroup from '~icons/solar/users-group-rounded-bold-duotone';
import SolarInbox from '~icons/solar/inbox-bold-duotone';
import SolarWallet from '~icons/solar/wallet-bold-duotone';
import SolarTicket from '~icons/solar/ticket-bold-duotone';
import SolarBillList from '~icons/solar/bill-list-bold-duotone';
import SolarDocumentText from '~icons/solar/document-text-bold-duotone';
import SolarLetter from '~icons/solar/letter-bold-duotone';
import SolarGlobal from '~icons/solar/global-bold-duotone';
import SolarShieldCheck from '~icons/solar/shield-check-bold-duotone';
import SolarLock from '~icons/solar/lock-bold-duotone';
import SolarBellBing from '~icons/solar/bell-bing-bold-duotone';
import SolarMagnifer from '~icons/solar/magnifer-bold-duotone';
import SolarMagicStick from '~icons/solar/magic-stick-3-bold-duotone';
import SolarSun2 from '~icons/solar/sun-2-bold-duotone';
import SolarMoonStars from '~icons/solar/moon-stars-bold-duotone';
import SolarUserCheck from '~icons/solar/user-check-rounded-bold-duotone';
import SolarCheckCircle from '~icons/solar/check-circle-bold-duotone';
import SolarDangerTriangle from '~icons/solar/danger-triangle-bold-duotone';
import SolarQuestionCircle from '~icons/solar/question-circle-bold-duotone';
import SolarClockCircle from '~icons/solar/clock-circle-bold-duotone';
import SolarVideocameraRecord from '~icons/solar/videocamera-record-bold-duotone';
import SolarChart2 from '~icons/solar/chart-2-bold-duotone';
import SolarEye from '~icons/solar/eye-bold-duotone';
import SolarCopy from '~icons/solar/copy-bold-duotone';
import SolarChatRoundDots from '~icons/solar/chat-round-dots-bold-duotone';
import SolarCompass from '~icons/solar/compass-bold-duotone';

import LucideSearch from '~icons/lucide/search';
import LucidePlus from '~icons/lucide/plus';
import LucideCheck from '~icons/lucide/check';
import LucideX from '~icons/lucide/x';
import LucideChevronDown from '~icons/lucide/chevron-down';
import LucideChevronRight from '~icons/lucide/chevron-right';
import LucideArrowUp from '~icons/lucide/arrow-up';
import LucideArrowDown from '~icons/lucide/arrow-down';
import LucideArrowRight from '~icons/lucide/arrow-right';
import LucideGripVertical from '~icons/lucide/grip-vertical';
import LucidePanelLeftClose from '~icons/lucide/panel-left-close';
import LucidePanelLeftOpen from '~icons/lucide/panel-left-open';
import LucideLogOut from '~icons/lucide/log-out';
import LucideSparkles from '~icons/lucide/sparkles';
import LucideSend from '~icons/lucide/send';

import MsMosque from '~icons/material-symbols/mosque-rounded';
import MsVerified from '~icons/material-symbols/verified-rounded';

export const ICON_REGISTRY = {
    // Solar Bold Duotone (Exact keys from config/navigation.php + platform modules)
    'solar:widget-2-bold-duotone': SolarWidget2,
    'solar:book-bold-duotone': SolarBook,
    'solar:book-2-bold-duotone': SolarBook2,
    'solar:folder-bold-duotone': SolarFolder,
    'solar:calendar-bold-duotone': SolarCalendar,
    'solar:clipboard-check-bold-duotone': SolarClipboardCheck,
    'solar:diploma-bold-duotone': SolarDiploma,
    'solar:users-group-rounded-bold-duotone': SolarUsersGroup,
    'solar:inbox-bold-duotone': SolarInbox,
    'solar:wallet-bold-duotone': SolarWallet,
    'solar:ticket-bold-duotone': SolarTicket,
    'solar:bill-list-bold-duotone': SolarBillList,
    'solar:document-text-bold-duotone': SolarDocumentText,
    'solar:letter-bold-duotone': SolarLetter,
    'solar:global-bold-duotone': SolarGlobal,
    'solar:shield-check-bold-duotone': SolarShieldCheck,
    'solar:lock-bold-duotone': SolarLock,
    'solar:bell-bing-bold-duotone': SolarBellBing,
    'solar:bell-bold-duotone': SolarBellBing,
    'solar:magnifer-bold-duotone': SolarMagnifer,
    'solar:magic-stick-3-bold-duotone': SolarMagicStick,
    'solar:stars-bold-duotone': SolarMagicStick,
    'solar:pallete-2-bold-duotone': SolarMagicStick,
    'solar:crown-star-bold-duotone': SolarDiploma,
    'solar:sun-2-bold-duotone': SolarSun2,
    'solar:moon-stars-bold-duotone': SolarMoonStars,
    'solar:user-circle-bold-duotone': SolarUserCheck,
    'solar:user-check-rounded-bold-duotone': SolarUserCheck,
    'solar:user-Check-rounded-bold-duotone': SolarUserCheck,
    'solar:user-plus-rounded-bold-duotone': SolarUsersGroup,
    'solar:check-circle-bold-duotone': SolarCheckCircle,
    'solar:close-circle-bold-duotone': SolarDangerTriangle,
    'solar:danger-triangle-bold-duotone': SolarDangerTriangle,
    'solar:info-circle-bold-duotone': SolarQuestionCircle,
    'solar:question-circle-bold-duotone': SolarQuestionCircle,
    'solar:clock-circle-bold-duotone': SolarClockCircle,
    'solar:videocamera-record-bold-duotone': SolarVideocameraRecord,
    'solar:upload-bold-duotone': SolarFolder,
    'solar:cloud-upload-bold-duotone': SolarFolder,
    'solar:copy-bold-duotone': SolarCopy,
    'solar:pen-new-square-bold-duotone': SolarDocumentText,
    'solar:add-circle-bold-duotone': LucidePlus,
    'solar:chart-2-bold-duotone': SolarChart2,
    'solar:graph-up-bold-duotone': SolarChart2,
    'solar:eye-bold-duotone': SolarEye,
    'solar:chat-round-dots-bold-duotone': SolarChatRoundDots,
    'solar:compass-bold-duotone': SolarCompass,
    'solar:verified-check-bold-duotone': MsVerified,

    // Lucide Utility
    'lucide:search': LucideSearch,
    'lucide:plus': LucidePlus,
    'lucide:check': LucideCheck,
    'lucide:x': LucideX,
    'lucide:chevron-down': LucideChevronDown,
    'lucide:chevron-up': LucideArrowUp,
    'lucide:chevron-left': LucideChevronRight,
    'lucide:chevron-right': LucideChevronRight,
    'lucide:arrow-up': LucideArrowUp,
    'lucide:arrow-down': LucideArrowDown,
    'lucide:arrow-left': LucideArrowRight,
    'lucide:arrow-right': LucideArrowRight,
    'lucide:trending-up': SolarChart2,
    'lucide:trending-down': SolarChart2,
    'lucide:pen-line': SolarDocumentText,
    'lucide:loader-circle': SolarClockCircle,
    'lucide:grip-vertical': LucideGripVertical,
    'lucide:panel-left-close': LucidePanelLeftClose,
    'lucide:panel-left-open': LucidePanelLeftOpen,
    'lucide:log-out': LucideLogOut,
    'lucide:sparkles': LucideSparkles,
    'lucide:send': LucideSend,
    'lucide:eye': SolarEye,
    'lucide:eye-off': SolarLock,
    'lucide:copy': SolarCopy,

    // Material Symbols
    'material-symbols:verified-rounded': MsVerified,
    'material-symbols:mosque-rounded': MsMosque,
    'material-symbols:menu-book-rounded': SolarBook2,
    'material-symbols:school-rounded': SolarDiploma,
    'material-symbols:security-rounded': SolarShieldCheck,
};

export const DIRECTIONAL_ICONS = new Set([
    'lucide:chevron-left',
    'lucide:chevron-right',
    'lucide:arrow-left',
    'lucide:arrow-right',
    'lucide:panel-left-close',
    'lucide:panel-left-open',
    'lucide:send',
    'lucide:log-out',
]);

export const ICON_GALLERY_GROUPS = [
    {
        id: 'navigation',
        titleKey: 'design.gallery_nav',
        icons: [
            'solar:widget-2-bold-duotone',
            'solar:book-bold-duotone',
            'solar:book-2-bold-duotone',
            'solar:folder-bold-duotone',
            'solar:calendar-bold-duotone',
            'solar:clipboard-check-bold-duotone',
            'solar:diploma-bold-duotone',
            'solar:users-group-rounded-bold-duotone',
            'solar:inbox-bold-duotone',
            'solar:wallet-bold-duotone',
            'solar:ticket-bold-duotone',
            'solar:bill-list-bold-duotone',
            'solar:document-text-bold-duotone',
            'solar:letter-bold-duotone',
            'solar:global-bold-duotone',
            'solar:shield-check-bold-duotone',
            'solar:lock-bold-duotone',
        ],
    },
    {
        id: 'learning',
        titleKey: 'design.gallery_learning',
        icons: [
            'material-symbols:mosque-rounded',
            'material-symbols:verified-rounded',
            'solar:videocamera-record-bold-duotone',
            'solar:compass-bold-duotone',
            'solar:chat-round-dots-bold-duotone',
            'solar:magic-stick-3-bold-duotone',
        ],
    },
    {
        id: 'actions_utility',
        titleKey: 'design.gallery_actions',
        icons: [
            'solar:magnifer-bold-duotone',
            'solar:bell-bing-bold-duotone',
            'solar:check-circle-bold-duotone',
            'solar:danger-triangle-bold-duotone',
            'solar:question-circle-bold-duotone',
            'solar:clock-circle-bold-duotone',
            'solar:sun-2-bold-duotone',
            'solar:moon-stars-bold-duotone',
            'solar:chart-2-bold-duotone',
            'solar:eye-bold-duotone',
            'solar:copy-bold-duotone',
            'lucide:search',
            'lucide:plus',
            'lucide:check',
            'lucide:x',
            'lucide:grip-vertical',
            'lucide:sparkles',
            'lucide:send',
        ],
    },
];
