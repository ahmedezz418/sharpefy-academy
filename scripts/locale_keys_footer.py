"""Shared ar/en/fr labels for the public footer; preserve existing editorial copy."""
from pathlib import Path
import runpy

KEYS = {
    'public.footer_label': ('تذييل الموقع', 'Site footer', 'Pied de page'),
    'public.footer_policies': ('السياسات والتوثيق', 'Policies & verification', 'Politiques et vérification'),
    'public.footer_rights': ('جميع الحقوق محفوظة.', 'All rights reserved.', 'Tous droits réservés.'),
    'public.footer_back_top': ('العودة للأعلى', 'Back to top', 'Retour en haut'),
}

if __name__ == '__main__':
    helper = runpy.run_path(str(Path(__file__).with_name('locale_keys_public_polish.py')))
    helper['merge_php'].__globals__['KEYS'] = KEYS
    helper['merge_php'](Path(__file__).resolve().parent.parent)
