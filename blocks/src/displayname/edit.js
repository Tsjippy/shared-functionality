import { __ } from "@wordpress/i18n";
import { useBlockProps } from "@wordpress/block-editor";
import { useSelect } from "@wordpress/data";
import { store as coreDataStore } from "@wordpress/core-data";

export default function Edit({ attributes, setAttributes }) {

  console.log('test');
  
  const currentUser = useSelect(
    (select) => select(coreDataStore).getCurrentUser(),
    []
  );

  const displayName = currentUser?.name || "";

  return (
    <span {...useBlockProps()}>
      {displayName}
    </span>
  );
}