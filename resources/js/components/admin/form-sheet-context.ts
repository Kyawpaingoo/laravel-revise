import { createContext, useContext, useEffect, useId } from 'react';

type FormSheetContextValue = {
    /** Close the sheet, asking first when there are unsaved changes. */
    requestClose: () => void;
    reportUnsaved: (id: string, hasUnsavedChanges: boolean) => void;
};

export const FormSheetContext = createContext<FormSheetContextValue>({
    requestClose: () => {},
    reportUnsaved: () => {},
});

export function useFormSheet(): Pick<FormSheetContextValue, 'requestClose'> {
    return useContext(FormSheetContext);
}

/** Tell the surrounding sheet whether closing it now would lose input. */
export function useUnsavedChanges(hasUnsavedChanges: boolean): void {
    const id = useId();
    const { reportUnsaved } = useContext(FormSheetContext);

    useEffect(() => {
        reportUnsaved(id, hasUnsavedChanges);

        return () => reportUnsaved(id, false);
    }, [id, hasUnsavedChanges, reportUnsaved]);
}
