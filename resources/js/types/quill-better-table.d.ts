declare module 'quill1.3.7-table-module' {
  import Quill from 'quill';

  export interface TableModule {
    insertTable(rows: number, columns: number): void;
  }

  export const TableModule: any;
  const quillTable: {
    TableModule: any;
  };
  export default quillTable;
}
