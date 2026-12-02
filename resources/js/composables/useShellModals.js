import { ref } from 'vue';

const assistantOpen = ref(false);
const commandPaletteOpen = ref(false);
const courseWizardOpen = ref(false);
const courseWizardProgramId = ref(null);
const designStudioOpen = ref(false);
const categoryManagerOpen = ref(false);
const teacherProfileOpen = ref(false);
const instructorModerationOpen = ref(false);

// Spec 010 modals
const reviewsModalOpen = ref(false);
const settingsModalOpen = ref(false);
const homeSectionsModalOpen = ref(false);
const reportsModalOpen = ref(false);
const rolesModalOpen = ref(false);
const pagesModalOpen = ref(false);
const templatesModalOpen = ref(false);
const auditModalOpen = ref(false);

export function useShellModals() {
    function openAssistant() {
        assistantOpen.value = true;
    }

    function closeAssistant() {
        assistantOpen.value = false;
    }

    function openCommandPalette() {
        commandPaletteOpen.value = true;
    }

    function openCourseWizard(programId = null) {
        courseWizardProgramId.value = programId;
        courseWizardOpen.value = true;
    }

    function closeCourseWizard() {
        courseWizardOpen.value = false;
        courseWizardProgramId.value = null;
    }

    function openDesignStudio() {
        designStudioOpen.value = true;
    }

    function openCategoryManager() {
        categoryManagerOpen.value = true;
    }

    function openTeacherProfile() {
        teacherProfileOpen.value = true;
    }

    function openInstructorModeration() {
        instructorModerationOpen.value = true;
    }

    function openReviewsModal() {
        reviewsModalOpen.value = true;
    }

    function openSettingsModal() {
        settingsModalOpen.value = true;
    }

    function openHomeSectionsModal() {
        homeSectionsModalOpen.value = true;
    }

    function openReportsModal() {
        reportsModalOpen.value = true;
    }

    function openRolesModal() {
        rolesModalOpen.value = true;
    }

    function openPagesModal() {
        pagesModalOpen.value = true;
    }

    function openTemplatesModal() {
        templatesModalOpen.value = true;
    }

    function openAuditModal() {
        auditModalOpen.value = true;
    }

    return {
        assistantOpen,
        commandPaletteOpen,
        courseWizardOpen,
        courseWizardProgramId,
        designStudioOpen,
        categoryManagerOpen,
        teacherProfileOpen,
        instructorModerationOpen,
        reviewsModalOpen,
        settingsModalOpen,
        homeSectionsModalOpen,
        reportsModalOpen,
        rolesModalOpen,
        pagesModalOpen,
        templatesModalOpen,
        auditModalOpen,
        openAssistant,
        closeAssistant,
        openCommandPalette,
        openCourseWizard,
        closeCourseWizard,
        openDesignStudio,
        openCategoryManager,
        openTeacherProfile,
        openInstructorModeration,
        openReviewsModal,
        openSettingsModal,
        openHomeSectionsModal,
        openReportsModal,
        openRolesModal,
        openPagesModal,
        openTemplatesModal,
        openAuditModal,
    };
}
